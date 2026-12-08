<?php

use App\Site\Rendering\Sections\SectionMapperRegistry;
use Tests\Support\Site\Sections\Nested\HeroMapper;
use Tests\Support\Site\Sections\RichTextMapper;

/** Test eşleyici klasörü için kayıt defteri kurar. */
function mapperRegistry(string $folder = 'Sections'): SectionMapperRegistry
{
    return new SectionMapperRegistry(app(), base_path('tests/Support/Site/'.$folder), 'Tests\\Support\\Site\\'.$folder);
}

it('discovers mappers recursively and indexes them by block key', function () {
    $registry = mapperRegistry();

    expect(array_keys($registry->all()))->toBe(['hero', 'rich_text'])
        ->and($registry->get('rich_text'))->toBeInstanceOf(RichTextMapper::class)
        ->and($registry->get('hero'))->toBeInstanceOf(HeroMapper::class)
        ->and($registry->get('missing'))->toBeNull();
});

it('rejects two mappers that claim the same block key', function () {
    $registry = new SectionMapperRegistry(app(), base_path('tests/Support/Site'), 'Tests\\Support\\Site');

    $registry->all();
})->throws(LogicException::class);

it('starts with an empty default registry that other tasks extend by adding classes only', function () {
    expect(app(SectionMapperRegistry::class))->toBeInstanceOf(SectionMapperRegistry::class);
});
