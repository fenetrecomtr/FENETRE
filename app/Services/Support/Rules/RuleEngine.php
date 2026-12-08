<?php

namespace App\Services\Support\Rules;

use App\Enums\Support\RuleActionType;
use App\Enums\Support\RuleEvent;
use App\Enums\Support\RuleField;
use App\Enums\Support\RuleOperator;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Enums\Support\TicketType;
use App\Models\Support\AssignmentRule;

/**
 * Atama kural motoru: etkin kuralları `position` sırasıyla değerlendirir, koşulların TÜMÜ (AND) sağlanırsa
 * eylemleri sonuca ekler; `stop_on_match` ilk eşleşmede durdurur. Yalnızca sonuç üretir; uygulamak servise aittir.
 */
class RuleEngine
{
    public function evaluate(RuleEvent $event, RuleContext $context): RuleOutcome
    {
        $outcome = new RuleOutcome;

        $rules = AssignmentRule::query()
            ->where('event', $event->value)
            ->where('is_active', true)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        foreach ($rules as $rule) {
            if (! $this->matches($rule, $context)) {
                continue;
            }

            $outcome->matchedRuleIds[] = $rule->getKey();

            foreach ($rule->actions as $action) {
                $this->apply($outcome, $action);
            }

            if ($rule->stop_on_match) {
                break;
            }
        }

        return $outcome;
    }

    private function matches(AssignmentRule $rule, RuleContext $context): bool
    {
        foreach ($rule->conditions as $condition) {
            $field = RuleField::tryFrom($condition['field']);
            $operator = RuleOperator::tryFrom($condition['operator']);

            if ($field === null || $operator === null || ! $this->compare($context->value($field), $operator, $condition['value'] ?? null)) {
                return false;
            }
        }

        return true;
    }

    private function compare(string|int|null $actual, RuleOperator $operator, mixed $expected): bool
    {
        $actualText = $actual === null ? '' : mb_strtolower((string) $actual);

        if ($operator === RuleOperator::IsEmpty) {
            return $actualText === '';
        }

        if ($operator === RuleOperator::IsNotEmpty) {
            return $actualText !== '';
        }

        if ($operator->needsList()) {
            $list = array_map(fn ($item): string => mb_strtolower((string) $item), (array) $expected);

            return in_array($actualText, $list, true) === ($operator === RuleOperator::In);
        }

        $needle = mb_strtolower((string) $expected);

        return match ($operator) {
            RuleOperator::Equals => $actualText === $needle,
            RuleOperator::NotEquals => $actualText !== $needle,
            RuleOperator::Contains => $needle !== '' && str_contains($actualText, $needle),
            RuleOperator::NotContains => $needle === '' || ! str_contains($actualText, $needle),
            RuleOperator::StartsWith => $needle !== '' && str_starts_with($actualText, $needle),
            RuleOperator::EndsWith => $needle !== '' && str_ends_with($actualText, $needle),
            RuleOperator::MatchesDomain => $needle !== '' && ($actualText === $needle || str_ends_with($actualText, '.'.$needle)),
            default => false,
        };
    }

    /** @param array{type?: string, value?: mixed} $action */
    private function apply(RuleOutcome $outcome, array $action): void
    {
        $type = RuleActionType::tryFrom((string) ($action['type'] ?? ''));
        $value = $action['value'] ?? null;

        match ($type) {
            RuleActionType::SetQueue => $outcome->queueId = (int) $value,
            RuleActionType::SetPriority => $outcome->priority = TicketPriority::tryFrom((string) $value),
            RuleActionType::SetCategory => $outcome->categoryId = (int) $value,
            RuleActionType::SetType => $outcome->type = TicketType::tryFrom((string) $value),
            RuleActionType::AddTags => $outcome->tags = array_values(array_unique([...$outcome->tags, ...array_map('strval', (array) $value)])),
            RuleActionType::AssignUser => $outcome->assignUserId = (int) $value,
            RuleActionType::AssignViaQueue => $outcome->assignViaQueue = true,
            RuleActionType::AddFollower => $outcome->followerUserIds[] = (int) $value,
            RuleActionType::SetStatus => $outcome->status = TicketStatus::tryFrom((string) $value),
            RuleActionType::MarkSpam => $outcome->markSpam = true,
            RuleActionType::SendAcknowledgement => $outcome->sendAcknowledgement = (bool) $value,
            RuleActionType::AddNote => $outcome->notes[] = (string) $value,
            null => null,
        };
    }
}
