<?php

use App\Enums\Cms\PageKind;
use App\Support\Cms\SeedModuleContent;
use App\Support\Cms\SeedPageBlocks;

it('modül profili giriş bloğu, anlatım ve çağrı bandıyla başlar', function (): void {
    $blocks = app(SeedModuleContent::class)->for('production', 'tr')['blocks'];

    expect(array_column($blocks, 'type'))->toBe(['hero', 'rich_text', 'cta_banner']);
});

it('ana sayfa galerisi hero ve bölümlerdeki görsellerle çakışmayan alanı gösterir', function (): void {
    $blocks = app(SeedPageBlocks::class)->for(PageKind::Home, 'tr');
    $gallery = collect($blocks)->firstWhere('type', 'screenshot_gallery');

    expect($gallery['data']['area'])->toBe('crm');
});
