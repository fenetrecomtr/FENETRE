<?php

namespace App\Filament\Resources\Support\AssignmentRules;

use App\Enums\Support\RuleOperator;
use App\Filament\Resources\Support\Tickets\TicketOperation;

/**
 * Atama kuralı formu ile saklanan JSON tanımı arasında dönüşüm yapar.
 *
 * Saklanan biçim `RuleDefinitionValidator` sözleşmesidir: koşul `{field, operator, value}`, eylem `{type, value}`.
 * Formda eylem türüne göre ayrı alanlar vardır (kuyruk seçici, öncelik seçici ...); bu sınıf onları tek `value`'ya indirger.
 */
final class RuleFormMapper
{
    /** Eylem türü => formdaki alan adı. Değersiz türler (`assign_via_queue`, `mark_spam`) burada yoktur. */
    private const ACTION_FIELDS = [
        'set_queue' => 'queue_id',
        'set_priority' => 'priority',
        'set_category' => 'category_id',
        'set_type' => 'ticket_type',
        'add_tags' => 'tags',
        'assign_user' => 'user_id',
        'add_follower' => 'user_id',
        'set_status' => 'status',
        'send_acknowledgement' => 'flag',
        'add_note' => 'note',
    ];

    /** Sayı beklenen eylem türleri (kimlik alanları). */
    private const INTEGER_ACTIONS = ['set_queue', 'set_category', 'assign_user', 'add_follower'];

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<array{field: string, operator: string, value?: mixed}>
     */
    public static function toConditions(array $rows): array
    {
        $conditions = [];

        foreach (array_values($rows) as $row) {
            $fieldName = (string) TicketOperation::value($row['field'] ?? '');
            $operatorName = (string) TicketOperation::value($row['operator'] ?? '');
            $operator = RuleOperator::tryFrom($operatorName);
            $condition = ['field' => $fieldName, 'operator' => $operatorName];

            if ($operator?->needsList()) {
                $condition['value'] = array_values(array_filter((array) ($row['values'] ?? []), fn ($item): bool => filled($item)));
            } elseif ($operator?->needsValue() ?? true) {
                $condition['value'] = trim((string) ($row['value'] ?? ''));
            }

            $conditions[] = $condition;
        }

        return $conditions;
    }

    /**
     * @param  array<int, array<string, mixed>>  $conditions
     * @return list<array<string, mixed>>
     */
    public static function fromConditions(array $conditions): array
    {
        return array_map(function (array $condition): array {
            $list = is_array($condition['value'] ?? null);

            return [
                'field' => $condition['field'] ?? null,
                'operator' => $condition['operator'] ?? null,
                'value' => $list ? null : ($condition['value'] ?? null),
                'values' => $list ? $condition['value'] : [],
            ];
        }, array_values($conditions));
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<array{type: string, value?: mixed}>
     */
    public static function toActions(array $rows): array
    {
        $actions = [];

        foreach (array_values($rows) as $row) {
            $type = (string) TicketOperation::value($row['type'] ?? '');
            $action = ['type' => $type];
            $field = self::ACTION_FIELDS[$type] ?? null;

            if ($field !== null) {
                $value = TicketOperation::value($row[$field] ?? null);
                $action['value'] = match (true) {
                    in_array($type, self::INTEGER_ACTIONS, true) => filled($value) ? (int) $value : null,
                    $type === 'send_acknowledgement' => (bool) $value,
                    $type === 'add_tags' => array_values(array_filter((array) $value, fn ($item): bool => filled($item))),
                    default => $value,
                };
            }

            $actions[] = $action;
        }

        return $actions;
    }

    /**
     * @param  array<int, array<string, mixed>>  $actions
     * @return list<array<string, mixed>>
     */
    public static function fromActions(array $actions): array
    {
        return array_map(function (array $action): array {
            $row = ['type' => $action['type'] ?? null];
            $field = self::ACTION_FIELDS[(string) ($action['type'] ?? '')] ?? null;

            if ($field !== null) {
                $row[$field] = $action['value'] ?? null;
            }

            return $row;
        }, array_values($actions));
    }
}
