<?php

namespace App\Services\Support\Rules;

use App\Enums\Support\RuleActionType;
use App\Enums\Support\RuleField;
use App\Enums\Support\RuleOperator;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Enums\Support\TicketType;
use App\Services\Support\Exceptions\InvalidRuleDefinition;

/**
 * Atama kuralı tanımını beyaz listeye karşı doğrular: bilinen alan/işleç/eylem, makul boyut, geçerli değer.
 * Kural kod yürütmez ve düzenli ifade içermez.
 */
class RuleDefinitionValidator
{
    private const MAX_CONDITIONS = 20;

    private const MAX_ACTIONS = 10;

    private const MAX_VALUE_LENGTH = 500;

    private const MAX_LIST_ITEMS = 50;

    /** @var list<TicketStatus> `set_status` eyleminin izin verdiği durumlar. */
    private const SETTABLE_STATUSES = [TicketStatus::Open, TicketStatus::OnHold];

    /**
     * @param  array<int, mixed>  $conditions
     * @param  array<int, mixed>  $actions
     *
     * @throws InvalidRuleDefinition
     */
    public function validate(array $conditions, array $actions): void
    {
        $problems = [];

        if (count($conditions) > self::MAX_CONDITIONS) {
            $problems[] = __('support.rules.too_many_conditions', ['max' => self::MAX_CONDITIONS]);
        }

        if ($actions === [] || count($actions) > self::MAX_ACTIONS) {
            $problems[] = __('support.rules.action_count', ['max' => self::MAX_ACTIONS]);
        }

        foreach (array_values($conditions) as $index => $condition) {
            array_push($problems, ...$this->conditionProblems($index + 1, $condition));
        }

        foreach (array_values($actions) as $index => $action) {
            array_push($problems, ...$this->actionProblems($index + 1, $action));
        }

        if ($problems !== []) {
            throw new InvalidRuleDefinition($problems);
        }
    }

    /** @return list<string> */
    private function conditionProblems(int $position, mixed $condition): array
    {
        if (! is_array($condition)) {
            return [__('support.rules.malformed_condition', ['n' => $position])];
        }

        $field = RuleField::tryFrom((string) ($condition['field'] ?? ''));
        $operator = RuleOperator::tryFrom((string) ($condition['operator'] ?? ''));

        if ($field === null) {
            return [__('support.rules.unknown_field', ['n' => $position])];
        }

        if ($operator === null) {
            return [__('support.rules.unknown_operator', ['n' => $position])];
        }

        if (! $field->isText() && in_array($operator, [RuleOperator::Contains, RuleOperator::NotContains, RuleOperator::StartsWith, RuleOperator::EndsWith], true)) {
            return [__('support.rules.operator_not_applicable', ['n' => $position])];
        }

        if (! $operator->needsValue()) {
            return [];
        }

        return $this->valueIsValid($condition['value'] ?? null, $operator->needsList())
            ? []
            : [__('support.rules.invalid_value', ['n' => $position])];
    }

    /** @return list<string> */
    private function actionProblems(int $position, mixed $action): array
    {
        if (! is_array($action)) {
            return [__('support.rules.malformed_action', ['n' => $position])];
        }

        $type = RuleActionType::tryFrom((string) ($action['type'] ?? ''));

        if ($type === null) {
            return [__('support.rules.unknown_action', ['n' => $position])];
        }

        $value = $action['value'] ?? null;

        $valid = match ($type) {
            RuleActionType::SetQueue, RuleActionType::SetCategory, RuleActionType::AssignUser, RuleActionType::AddFollower => is_int($value) && $value > 0,
            RuleActionType::SetPriority => is_string($value) && TicketPriority::tryFrom($value) !== null,
            RuleActionType::SetType => is_string($value) && TicketType::tryFrom($value) !== null,
            RuleActionType::SetStatus => is_string($value) && in_array(TicketStatus::tryFrom($value), self::SETTABLE_STATUSES, true),
            RuleActionType::AddTags => $this->valueIsValid($value, true),
            RuleActionType::SendAcknowledgement => is_bool($value),
            RuleActionType::AddNote => is_string($value) && trim($value) !== '' && mb_strlen($value) <= 2000,
            RuleActionType::AssignViaQueue, RuleActionType::MarkSpam => true,
        };

        return $valid ? [] : [__('support.rules.invalid_action_value', ['n' => $position])];
    }

    private function valueIsValid(mixed $value, bool $list): bool
    {
        if ($list) {
            return is_array($value) && $value !== [] && count($value) <= self::MAX_LIST_ITEMS
                && array_all($value, fn ($item): bool => $this->scalarIsValid($item));
        }

        return $this->scalarIsValid($value);
    }

    private function scalarIsValid(mixed $value): bool
    {
        if (is_int($value)) {
            return true;
        }

        return is_string($value) && trim($value) !== '' && mb_strlen($value) <= self::MAX_VALUE_LENGTH;
    }
}
