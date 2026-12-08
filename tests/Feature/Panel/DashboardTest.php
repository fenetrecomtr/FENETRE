<?php

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\ManageGeneralSettings;
use App\Filament\Widgets\Dashboard\RecentActivity;
use App\Http\Middleware\SetUserLocale;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Filament\Http\Middleware\Authenticate;
use Livewire\Livewire;

it('shows the login page to guests', function () {
    $this->get('/admin/login')->assertOk();
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('lets an active admin open the dashboard', function () {
    $this->actingAs(User::factory()->owner()->create());

    $this->get('/admin')->assertOk();
});

it('blocks inactive users from the panel', function () {
    $this->actingAs(User::factory()->owner()->create(['is_active' => false]));

    $this->get('/admin')->assertForbidden();
});

it('lists recent activity', function () {
    $this->actingAs(User::factory()->owner()->create());
    activity()->log('Lisans oluşturuldu');

    Livewire::test(RecentActivity::class)->assertSee('Lisans oluşturuldu');
});

it('renders the dashboard title in the user locale', function () {
    $this->actingAs(User::factory()->owner()->create(['locale' => 'de']));

    $this->get('/admin')->assertSee('Willkommen')->assertDontSee('Hoş geldiniz');
});

it('logs an admin in through the login form', function () {
    $user = User::factory()->owner()->create(['password' => 'Test-Pass-123']);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'Test-Pass-123'])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
});

it('rejects a wrong password at login', function () {
    $user = User::factory()->owner()->create(['password' => 'Test-Pass-123']);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'yanlis'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});

it('rejects an inactive account at login', function () {
    $user = User::factory()->owner()->create(['password' => 'Test-Pass-123', 'is_active' => false]);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'Test-Pass-123'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});

it('exposes the app authentication contracts required by the panel', function () {
    $user = User::factory()->owner()->create();

    $user->saveAppAuthenticationSecret('SECRET');
    $user->saveAppAuthenticationRecoveryCodes(['a', 'b']);

    expect($user->fresh()->getAppAuthenticationSecret())->toBe('SECRET')
        ->and($user->fresh()->getAppAuthenticationRecoveryCodes())->toBe(['a', 'b'])
        ->and($user->getAttributes()['app_authentication_secret'])->not->toBe('SECRET');
});

it('revokes access on Livewire requests when the admin is deactivated mid-session', function () {
    $user = User::factory()->owner()->create();
    $this->actingAs($user);

    $component = Livewire::test(ManageGeneralSettings::class);
    // Gözlemci kullanıcının kendini pasife almasını engeller; yönetici başka yoldan pasife aldı varsayılır.
    $user->forceFill(['is_active' => false])->saveQuietly();

    $component->call('save')->assertForbidden();
});

it('re-applies auth and locale middleware on Livewire update requests', function () {
    $persistent = Livewire::getPersistentMiddleware();

    expect($persistent)->toContain(SetUserLocale::class)
        ->and($persistent)->toContain(Authenticate::class);
});

it('applies the new locale right after the profile is saved', function () {
    $this->actingAs($user = User::factory()->owner()->create(['locale' => 'tr']));

    Livewire::test(EditProfile::class)
        ->fillForm(['name' => $user->name, 'email' => $user->email, 'locale' => 'fr'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->fresh()->locale)->toBe('fr')->and(app()->getLocale())->toBe('fr');
});
