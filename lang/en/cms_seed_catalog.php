<?php

/*
| Katalog tohum metinleri (plan özetleri) ve tohum yenileme komutunun (`site:seed-refresh`) çıktı metinleri.
*/

return [
    'plans' => [
        'starter' => 'For small teams that want sales, stock and core finance in one place.',
        'business' => 'For growing businesses that also need accounting and project management.',
        'enterprise' => 'For organizations that need broad coverage, including human resources and automation.',
    ],
    'matrix' => ['group' => 'Modules'],
    'refresh' => [
        'description' => 'Refreshes old seed images and untouched seed pages (default: dry run)',
        'nothing' => 'There is no old seed content to refresh.',
        'dry_run' => ':count change planned. Add --apply to apply it.|:count changes planned. Add --apply to apply them.',
        'applied' => ':count change applied.|:count changes applied.',
        'kind' => 'Type',
        'target' => 'Target',
        'art' => 'Image',
        'page' => 'Page',
        'plan' => 'Plan Summary',
        'legal' => 'Legal Page',
        'pricing' => 'Pricing Text',
        'matrix' => 'Comparison Row',
        'link' => 'Outdated Link',
    ],
];
