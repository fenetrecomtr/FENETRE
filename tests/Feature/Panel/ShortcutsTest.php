<?php

use App\Models\User;
use App\Support\Shortcuts\Shortcut;
use App\Support\Shortcuts\ShortcutAction;
use App\Support\Shortcuts\ShortcutCategory;
use App\Support\Shortcuts\ShortcutRegistry;

afterEach(fn () => ShortcutRegistry::flush());

/** Panel bağlamını kurar: kayıt defteri sayfa adreslerini panelden üretir. */
function bootPanelFor(User $user): void
{
    test()->actingAs($user);
    Filament\Facades\Filament::setCurrentPanel('admin');
}

it('has no conflicting or prefix-colliding key sequences', function () {
    bootPanelFor(User::factory()->owner()->create());

    $sequences = ShortcutRegistry::all()->map(fn (Shortcut $shortcut): string => $shortcut->sequence());

    expect($sequences->duplicates()->all())->toBe([]);

    foreach ($sequences as $sequence) {
        foreach ($sequences as $other) {
            if ($sequence !== $other) {
                expect(str_starts_with($other, $sequence.' '))->toBeFalse("'{$sequence}' is a prefix of '{$other}'");
            }
        }
    }
});

it('defines every shortcut with a known action and a navigation target where needed', function () {
    bootPanelFor(User::factory()->owner()->create());

    ShortcutRegistry::all()->each(function (Shortcut $shortcut): void {
        expect($shortcut->keys)->not->toBeEmpty()
            ->and($shortcut->category)->toBeInstanceOf(ShortcutCategory::class);

        if (in_array($shortcut->action, [ShortcutAction::Navigate, ShortcutAction::Click], true)) {
            expect($shortcut->target)->not->toBeEmpty();
        }
    });
});

it('lets new pages add their own shortcuts without touching the registry', function () {
    bootPanelFor(User::factory()->owner()->create());

    ShortcutRegistry::extend(fn (): array => [
        new Shortcut('go-reports', ShortcutCategory::Navigation, ['g', 'r'], 'go_dashboard', ShortcutAction::Navigate, '/admin/reports'),
    ]);

    expect(ShortcutRegistry::all()->pluck('id'))->toContain('go-reports');
});

it('has complete translations in every supported language', function () {
    bootPanelFor(User::factory()->owner()->create());

    $labelKeys = ShortcutRegistry::all()->pluck('labelKey')->all();
    $reference = Arr::dot(require lang_path('tr/shortcuts.php'));

    foreach (array_keys(config('locales.supported')) as $locale) {
        $translations = Arr::dot(require lang_path("{$locale}/shortcuts.php"));

        expect(array_keys($translations))->toEqualCanonicalizing(array_keys($reference), "keys differ for {$locale}");

        foreach ($labelKeys as $labelKey) {
            expect($translations)->toHaveKey("actions.{$labelKey}");
        }

        expect(array_filter($translations, fn (string $text): bool => trim($text) === ''))->toBe([]);
    }
});

it('embeds the shortcut data and help dialog for signed-in admins', function () {
    $this->actingAs(User::factory()->owner()->create());

    $response = $this->get('/admin/customers')->assertOk();

    $response->assertSee('id="panel-shortcuts-data"', false)
        ->assertSee('data-shortcuts-help', false)
        ->assertSee(__('shortcuts.title'));

    preg_match('#<script type="application/json" id="panel-shortcuts-data">(.*?)</script>#s', $response->getContent(), $matches);
    $payload = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);

    expect(collect($payload)->pluck('id'))->toContain('search', 'help', 'go-customers', 'go-settings');
});

it('does not embed shortcuts on the login page', function () {
    $this->get('/admin/login')->assertOk()->assertDontSee('panel-shortcuts-data', false);
});

it('renders the help dialog in the signed-in user locale', function (string $locale) {
    $this->actingAs(User::factory()->owner()->create(['locale' => $locale]));

    $this->get('/admin/plans')->assertSee(trans('shortcuts.title', locale: $locale));
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('guards the key handler against events without a key and re-reads the table after navigation', function () {
    $script = file_get_contents(resource_path('js/panel/shortcuts.js'));

    expect($script)->toContain("typeof event.key !== 'string'")
        ->and($script)->toContain('element === shortcutsSource');
});
