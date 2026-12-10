<?php

use App\Auth\Permission;
use App\Filament\Pages\Api\ManageApiSettings;
use App\Filament\Pages\Comms\ManageNotificationSettings;
use App\Filament\Pages\Comms\NotificationPreferences;
use App\Models\User;
use App\Services\Api\ApiOptions;
use App\Services\Comms\Digest\DigestPreference;
use App\Settings\ApiSettings;
use App\Settings\NotificationSettings;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

it('lets an owner turn the digest on and validates the send time', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ManageNotificationSettings::class)
        ->fillForm(['digest_enabled' => true, 'digest_send_at' => '25:99'])
        ->call('save')
        ->assertHasFormErrors(['digest_send_at']);

    Livewire::test(ManageNotificationSettings::class)
        ->fillForm(['digest_enabled' => true, 'digest_send_at' => '07:30'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(NotificationSettings::class)->digest_enabled)->toBeTrue()
        ->and(app(NotificationSettings::class)->digest_send_at)->toBe('07:30');
});

it('refuses to save without the manage permission', function () {
    $this->actingAs(User::factory()->admin()->create());
    Gate::before(fn (?User $u, string $ability) => $ability === Permission::SettingsMailManage->value ? false : null);

    Livewire::test(ManageNotificationSettings::class)->call('save')->assertForbidden();
});

it('shows the digest toggle on the preferences page only while the digest is enabled and stores the choice', function () {
    $this->actingAs($user = User::factory()->admin()->create());

    Livewire::test(NotificationPreferences::class)->assertFormFieldDoesNotExist('digest');

    $settings = app(NotificationSettings::class);
    $settings->digest_enabled = true;
    $settings->save();

    Livewire::test(NotificationPreferences::class)->assertFormFieldExists('digest')->fillForm(['digest' => true])->call('save');

    expect(app(DigestPreference::class)->isOptedIn($user))->toBeTrue();
});

it('lets an administrator override API options from the panel and falls back to the environment when blank', function () {
    config(['api.rate_limit_per_minute' => 120, 'api.enabled' => true]);
    $this->actingAs(User::factory()->owner()->create());

    expect(ApiOptions::rateLimitPerMinute())->toBe(120);

    Livewire::test(ManageApiSettings::class)
        ->fillForm(['rate_limit_per_minute' => 30, 'enabled' => '0', 'token_default_days' => 30, 'token_max_days' => 60])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(ApiOptions::rateLimitPerMinute())->toBe(30)
        ->and(ApiOptions::enabled())->toBeFalse()
        ->and(app(ApiSettings::class)->token_max_days)->toBe(60);

    Livewire::test(ManageApiSettings::class)
        ->fillForm(['rate_limit_per_minute' => null, 'enabled' => ''])
        ->call('save');

    expect(ApiOptions::rateLimitPerMinute())->toBe(120)->and(ApiOptions::enabled())->toBeTrue();
});

it('rejects a maximum token lifetime shorter than the default', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ManageApiSettings::class)
        ->fillForm(['token_default_days' => 90, 'token_max_days' => 30])
        ->call('save')
        ->assertHasFormErrors(['token_max_days']);
});

it('accepts a maximum token lifetime on its own when the default lifetime is left to the environment', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ManageApiSettings::class)
        ->fillForm(['token_default_days' => null, 'token_max_days' => 60])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(ApiSettings::class)->token_max_days)->toBe(60);
});

it('blocks users without the API settings permission', function () {
    $this->actingAs(User::factory()->viewer()->create());

    Livewire::test(ManageApiSettings::class)->assertForbidden();
});
