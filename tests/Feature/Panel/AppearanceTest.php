<?php

use App\Models\User;
use App\Support\Panel\BlackPalette;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;

it('uses a black primary color on a light background and no topbar', function () {
    $panel = Filament::getPanel('admin');

    expect($panel->hasTopbar())->toBeFalse()
        ->and($panel->hasDatabaseNotifications())->toBeTrue()
        ->and($panel->getColors()['primary'])->toBe(BlackPalette::shades())
        ->and($panel->getColors())->toHaveKey('gray');
});

it('declares the theme layers in the required order and leaves theme tokens untouched', function () {
    $css = file_get_contents(resource_path('css/filament/admin/theme.css'));

    $positions = array_map(fn (string $needle): int|false => strpos($css, $needle), [
        'compact-theme/resources/css/layers.css',
        'filament/filament/resources/css/theme.css',
        'sharp-theme/resources/css/theme.css',
        'compact-theme/resources/css/theme.css',
    ]);

    expect($positions)->each->toBeInt()->and($positions)->toBe(collect($positions)->sort()->values()->all());

    // Sharp demosuyla birebir görünüm: radius/ölçü token'ları geçersiz kılınmaz.
    expect($css)->not->toContain('--sharp-theme-')->and($css)->not->toContain('--compact-theme-');
});

it('creates a database notification record for the signed-in admin', function () {
    $user = User::factory()->owner()->create();
    Notification::make()->title('Hazır')->sendToDatabase($user);

    expect($user->notifications()->count())->toBe(1);
});
