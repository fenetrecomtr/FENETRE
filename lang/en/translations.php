<?php

return [
    'title' => 'Translation Management',
    'heading' => 'Translation Management',
    'columns' => [
        'group' => 'File',
        'key' => 'Key',
    ],
    'status' => [
        'missing' => 'Missing',
        'overridden' => 'Edited',
    ],
    'stats' => [
        'missing' => ':locale: :count missing',
        'complete' => ':locale: complete',
    ],
    'filters' => [
        'group' => 'File',
        'missing_locale' => 'Missing Translation Language',
        'any_missing' => 'Missing in Any Language',
        'overridden' => 'Edited Only',
    ],
    'actions' => [
        'edit' => 'Edit',
        'edit_heading' => 'Edit Translation',
        'revert' => 'Revert to File Value',
        'revert_heading' => 'Revert to the file value?',
        'revert_description' => 'All values entered in the panel for this key are deleted; the values in the language files apply again.',
        'export' => 'Export',
        'export_scope' => 'Scope',
        'export_overrides' => 'Panel Edits Only',
        'export_all' => 'All Translations',
    ],
    'form' => [
        'key' => 'Key',
        'file_value' => 'File value: :value',
        'hint' => 'Leaving a field empty or entering the file value reverts to the file value. Placeholders (e.g. :name) must be kept exactly.',
    ],
    'notifications' => [
        'saved' => 'Translation saved.',
        'reverted' => 'Reverted to the file value.',
    ],
    'validation' => [
        'placeholders' => 'Placeholders must match the source text. Expected: :expected',
        'too_long' => 'A translation can be at most :max characters long.',
        'readonly_group' => 'This translation group (:group) contains security messages and cannot be changed from the panel.',
        'no_html' => 'A translation must be plain text; the characters "<" and ">" are not allowed.',
        'critical_group' => 'This translation group (:group) carries critical content such as emails, confirmations and permission texts; only users with the critical translations permission can change it.',
        'no_links' => 'Translations cannot contain links; links that are not in the source text (URLs, “[text](url)”, mailto:) are not accepted.',
        'plural' => 'The plural structure must match the source text (“|” separators and {n} / [n,m] selectors). Expected: :expected',
    ],
];
