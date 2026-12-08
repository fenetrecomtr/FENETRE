<?php

use Illuminate\Support\Facades\Blade;

/*
| Section yerleşim sözleşmeleri: süreç hattı adım sayısını CSS'e bildirir, blog akışında tek görünür liste başlığı vardır,
| gizli dizin başlığı ekran okuyucuda kalır.
*/

it('tells the process rail how many steps it lays out', function () {
    $steps = array_map(fn (int $number): array => ['title' => "Step {$number}", 'description' => 'Text'], range(1, 5));

    expect(Blade::render('<x-ui.section.process-rail title="Flow" :steps="$steps" />', ['steps' => $steps]))->toContain('data-steps="5"');
});

it('gives the blog feed one list title and puts entries one level below it', function () {
    $html = Blade::render('<x-ui.section.blog-feed title="All Posts" :posts="$posts" />', ['posts' => [['title' => 'First', 'href' => '/blog/first/']]]);

    expect(substr_count($html, '<h2'))->toBe(1)
        ->and($html)->toContain('<h3 class="ui-blog-feed-entry-title"')
        ->not->toContain('ui-blog-feed-index-title');
});

it('keeps a hidden directory title for screen readers', function () {
    $html = Blade::render('<x-ui.section.services-index title="Modules" :title-hidden="true" :items="$items" />', ['items' => [['title' => 'Catalog']]]);

    expect($html)->toContain('ui-section-services-index-heading ui-sr-only');
});
