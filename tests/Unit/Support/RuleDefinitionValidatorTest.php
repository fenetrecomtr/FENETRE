<?php

use App\Services\Support\Exceptions\InvalidRuleDefinition;
use App\Services\Support\Rules\RuleDefinitionValidator;

function validRuleActions(): array
{
    return [['type' => 'set_priority', 'value' => 'high']];
}

it('accepts a well-formed rule', function () {
    expect(fn () => (new RuleDefinitionValidator)->validate(
        [['field' => 'subject', 'operator' => 'contains', 'value' => 'invoice'], ['field' => 'channel', 'operator' => 'in', 'value' => ['email', 'erp']]],
        [...validRuleActions(), ['type' => 'add_tags', 'value' => ['billing']], ['type' => 'assign_via_queue']],
    ))->not->toThrow(InvalidRuleDefinition::class);
});

it('rejects definitions outside the whitelist', function (array $conditions, array $actions) {
    expect(fn () => (new RuleDefinitionValidator)->validate($conditions, $actions))->toThrow(InvalidRuleDefinition::class);
})->with([
    'unknown field' => [[['field' => 'password', 'operator' => 'equals', 'value' => 'x']], validRuleActions()],
    'regex operator' => [[['field' => 'subject', 'operator' => 'matches_regex', 'value' => '.*']], validRuleActions()],
    'text operator on a non-text field' => [[['field' => 'priority', 'operator' => 'contains', 'value' => 'hi']], validRuleActions()],
    'missing value' => [[['field' => 'subject', 'operator' => 'equals']], validRuleActions()],
    'list operator without a list' => [[['field' => 'channel', 'operator' => 'in', 'value' => 'email']], validRuleActions()],
    'oversized value' => [[['field' => 'subject', 'operator' => 'equals', 'value' => str_repeat('a', 501)]], validRuleActions()],
    'no actions' => [[], []],
    'unknown action' => [[], [['type' => 'run_code', 'value' => 'phpinfo()']]],
    'invalid priority' => [[], [['type' => 'set_priority', 'value' => 'critical']]],
    'status outside open/on_hold' => [[], [['type' => 'set_status', 'value' => 'closed']]],
    'non numeric queue' => [[], [['type' => 'set_queue', 'value' => 'abc']]],
    'too many conditions' => [array_fill(0, 21, ['field' => 'subject', 'operator' => 'is_empty']), validRuleActions()],
]);
