<?php

use App\Filament\Resources\Cms\Features\FeatureGroupResource;
use App\Filament\Resources\Cms\Menus\MenuResource;
use App\Filament\Resources\Cms\Profiles\CatalogProfileResource;
use App\Site\Audit\InternalLinkAuditor;
use Illuminate\Support\Facades\Artisan;

it('registers the menu, feature and profile resources with panel pages', function (string $resource) {
    expect($resource::getPages())->toHaveKey('index')
        ->and($resource::getModel())->not->toBeEmpty();
})->with([MenuResource::class, FeatureGroupResource::class, CatalogProfileResource::class]);

it('rebuilds the route index from the command', function () {
    expect(Artisan::call('site:routes-rebuild'))->toBe(0);
});

it('reports a clean link audit when no content links to missing pages', function () {
    // Kırık bağlantı denetiminin bulduğu durum `Site/Ops/InternalLinkAuditTest` içinde sınanır; burada temiz sonuç beklenir.
    expect(app(InternalLinkAuditor::class)->run())->toBe([])
        ->and(Artisan::call('site:audit-links'))->toBe(0);
});
