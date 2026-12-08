<?php

use App\Site\Blocks\BlockRegistry;
use Tests\Unit\Site\Blocks\Fixtures\AlphaBlock;

it('discovers block classes from any directory and namespace', function () {
    $registry = new BlockRegistry(app(), __DIR__.'/Fixtures', 'Tests\\Unit\\Site\\Blocks\\Fixtures');

    expect(array_keys($registry->all()))->toBe(['alpha'])
        ->and($registry->get('alpha'))->toBeInstanceOf(AlphaBlock::class)
        ->and($registry->get('alpha')->key())->toBe('alpha');
});
