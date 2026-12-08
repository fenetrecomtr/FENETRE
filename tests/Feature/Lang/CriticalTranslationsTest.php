<?php

use App\Auth\Permission;
use App\Enums\UserRole;
use App\Filament\Pages\TranslationManager;
use App\Models\TranslationOverride;
use App\Models\User;
use App\Support\Lang\LangFiles;
use App\Support\Lang\OverrideStore;
use App\Support\Lang\OverrideValidator;
use App\Support\Lang\TranslationEditor;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** Kritik gruptan var olan bir anahtar (kaynak dil dosyasından). */
const CRITICAL_GROUP = 'security';

function criticalKey(): string
{
    return array_key_first(app(LangFiles::class)->flat('tr', CRITICAL_GROUP));
}

it('has a permission that only owner and admin hold', function () {
    expect(Permission::TranslationsManageCritical->isCritical())->toBeTrue();

    foreach (['owner' => true, 'admin' => true, 'editor' => false, 'support' => false, 'viewer' => false] as $role => $expected) {
        $user = User::factory()->state(['role' => UserRole::from($role)])->create();

        expect($user->can(Permission::TranslationsManageCritical->value))->toBe($expected, $role);
    }
});

it('stops an editor from overriding critical groups through the editor and the store', function () {
    $this->actingAs(User::factory()->editor()->create());
    $key = criticalKey();

    expect(app(TranslationEditor::class)->canManage(CRITICAL_GROUP))->toBeFalse()
        ->and(fn () => app(TranslationEditor::class)->save(CRITICAL_GROUP, $key, ['en' => 'Plain']))->toThrow(AuthorizationException::class)
        ->and(fn () => app(TranslationEditor::class)->revert(CRITICAL_GROUP, $key))->toThrow(AuthorizationException::class)
        ->and(fn () => app(OverrideStore::class)->put('en', CRITICAL_GROUP, $key, 'Plain'))->toThrow(InvalidArgumentException::class)
        ->and(TranslationOverride::count())->toBe(0);
});

it('hides the edit action of critical groups from an editor but not of ordinary groups', function () {
    $this->actingAs(User::factory()->editor()->create());

    Livewire::test(TranslationManager::class)
        ->filterTable('group', CRITICAL_GROUP)
        ->assertTableActionHidden('edit', CRITICAL_GROUP.'|'.criticalKey())
        ->filterTable('group', 'settings')
        ->assertTableActionVisible('edit', 'settings|general.title');
});

it('lets an owner change a critical group', function () {
    $this->actingAs(User::factory()->owner()->create());
    $key = criticalKey();

    app(TranslationEditor::class)->save(CRITICAL_GROUP, $key, ['en' => 'Plain text']);

    expect(TranslationOverride::where(['group' => CRITICAL_GROUP, 'key' => $key])->count())->toBe(1);
});

it('requires the password window for a critical group even for an owner', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(TranslationManager::class)
        ->filterTable('group', CRITICAL_GROUP)
        ->callTableAction('edit', CRITICAL_GROUP.'|'.criticalKey(), ['value_en' => 'Plain text'])
        ->assertHasTableActionErrors(['sudo_password']);

    expect(TranslationOverride::count())->toBe(0);
});

it('rejects links that the source text does not contain', function (string $value) {
    $this->actingAs(User::factory()->owner()->create());
    $validator = app(OverrideValidator::class);

    expect($validator->error('settings', 'general.title', $value))->toBe(__('translations.validation.no_links'));
})->with([
    'markdown link' => ['Genel [tıkla](https://example.org)'],
    'absolute address' => ['Visit https://example.org now'],
    'mailto' => ['Write mailto:someone@example.org'],
    'www address' => ['Go www.example.org'],
]);

it('still accepts a value whose link count matches the source', function () {
    $this->actingAs(User::factory()->owner()->create());
    $key = collect(app(LangFiles::class)->flat('tr', 'seo'))->filter(fn (string $v): bool => str_contains($v, '](adres)'))->keys()->first();
    $source = app(LangFiles::class)->flat('tr', 'seo')[$key];

    expect(app(OverrideValidator::class)->error('seo', $key, $source))->toBeNull();
});

it('logs a translations export in the security log', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(TranslationManager::class)
        ->callAction(TestAction::make('export')->table(), ['scope' => 'all']);

    $log = Activity::where('log_name', 'security')->where('event', 'translations_exported')->first();

    expect($log)->not->toBeNull()
        ->and($log->getProperty('scope'))->toBe('all')
        ->and($log->getProperty('rows'))->toBeGreaterThan(0);
});
