<?php

use App\Site\Rendering\HandlerRegistry;
use App\Site\Rendering\Handlers\PageHandler;
use App\Site\Rendering\SiteContext;
use Tests\Support\Site\Handlers\HighHandler;
use Tests\Support\Site\Handlers\LowHandler;

/** Test işleyici klasörü için kayıt defteri kurar. */
function handlerRegistry(string $folder = 'Handlers'): HandlerRegistry
{
    return new HandlerRegistry(app(), base_path('tests/Support/Site/'.$folder), 'Tests\\Support\\Site\\'.$folder);
}

it('discovers concrete handlers from the directory and ignores unrelated or abstract classes', function () {
    $classes = array_map(fn ($handler): string => $handler::class, handlerRegistry()->all());

    expect($classes)->toBe([HighHandler::class, LowHandler::class]);
});

it('picks the highest priority handler that supports the context', function () {
    $registry = handlerRegistry();

    expect($registry->for(new SiteContext('tr', 'x', kind: 'special'))::class)->toBe(HighHandler::class)
        ->and($registry->for(new SiteContext('tr', 'x', kind: 'other'))::class)->toBe(LowHandler::class);
});

it('fails loudly when two handlers of equal priority match the same context', function () {
    handlerRegistry('HandlersTied')->for(new SiteContext('tr', 'x'));
})->throws(LogicException::class);

it('ships the generic page handler as the lowest priority fallback', function () {
    $handlers = app(HandlerRegistry::class)->all();

    expect(collect($handlers)->map(fn ($handler): string => $handler::class))->toContain(PageHandler::class)
        ->and(collect($handlers)->last())->toBeInstanceOf(PageHandler::class)
        ->and(collect($handlers)->filter(fn ($handler): bool => $handler->priority() === 0)->count())->toBe(1);
});

it('answers null when no handler supports the context', function () {
    expect(handlerRegistry('Sections')->for(new SiteContext('tr', 'x')))->toBeNull();
});
