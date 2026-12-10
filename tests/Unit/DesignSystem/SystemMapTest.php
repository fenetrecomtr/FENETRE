<?php

use App\Support\DesignSystem\SystemMap;

it('drops unnamed nodes, unknown sides and nodes beyond the per-side limit', function () {
    $nodes = [['side' => 'top', 'label' => ' ', 'icon' => 'cart'], ['side' => 'diagonal', 'label' => 'Kayip']];
    foreach (range(1, SystemMap::MAX_NODES_PER_SIDE + 2) as $number) {
        $nodes[] = ['side' => 'bottom', 'label' => "Dugum {$number}"];
    }

    $sides = SystemMap::sides($nodes, ['bottom' => 'Alt']);

    expect($sides['top']['nodes'])->toBe([])
        ->and($sides['bottom']['nodes'])->toHaveCount(SystemMap::MAX_NODES_PER_SIDE)
        ->and($sides['bottom']['label'])->toBe('Alt')
        ->and(collect($sides)->pluck('nodes')->flatten(1)->pluck('label')->contains('Kayip'))->toBeFalse();
});

it('limits label lengths and falls back to a known icon', function () {
    $sides = SystemMap::sides([['side' => 'top', 'label' => str_repeat('a', 40), 'caption' => str_repeat('b', 60), 'icon' => 'unknown']]);
    $node = $sides['top']['nodes'][0];

    expect(mb_strlen($node['label']))->toBeLessThanOrEqual(SystemMap::LABEL_LIMIT)
        ->and(mb_strlen($node['caption']))->toBeLessThanOrEqual(SystemMap::CAPTION_LIMIT)
        ->and($node['icon'])->toBe('cube');
});

it('splits the core label into at most two balanced lines', function () {
    expect(SystemMap::coreLines('Tek'))->toBe(['Tek'])
        ->and(SystemMap::coreLines('Tek Platform'))->toBe(['Tek', 'Platform'])
        ->and(SystemMap::coreLines('Bir Iki Uc Dort'))->toHaveCount(2)
        ->and(SystemMap::coreLines(''))->toBe([]);
});

it('draws one path and the configured particles per node, all flowing toward the core', function () {
    $layout = SystemMap::layout(SystemMap::sides([
        ['side' => 'top', 'label' => 'A'],
        ['side' => 'end', 'label' => 'B'],
    ]));
    $core = SystemMap::core();

    expect($layout['nodes'])->toHaveCount(2)
        ->and($layout['particles'])->toHaveCount(4)
        ->and($layout['nodes'][0]['path'])->toEndWith("{$core['x']} {$core['y']}")
        ->and($layout['nodes'][1]['path'])->toEndWith("{$core['x']} {$core['y']}");
});

it('keeps every node inside the drawing area', function () {
    $nodes = [];
    foreach (SystemMap::SIDES as $side) {
        foreach (range(1, SystemMap::MAX_NODES_PER_SIDE) as $number) {
            $nodes[] = ['side' => $side, 'label' => "N{$number}"];
        }
    }

    foreach (SystemMap::layout(SystemMap::sides($nodes))['nodes'] as $node) {
        expect($node['x'])->toBeGreaterThan(SystemMap::NODE_RADIUS)->toBeLessThan(SystemMap::WIDTH - SystemMap::NODE_RADIUS)
            ->and($node['y'])->toBeGreaterThan(SystemMap::NODE_RADIUS)->toBeLessThan(SystemMap::HEIGHT - SystemMap::NODE_RADIUS);
    }
});

it('draws every node icon from the Heroicons set', function () {
    foreach (array_keys(SystemMap::ICONS) as $icon) {
        expect(SystemMap::iconMarkup($icon))->toContain('<path');
    }

    expect(SystemMap::iconMarkup('unknown'))->toBe(SystemMap::iconMarkup('cube'));
});
