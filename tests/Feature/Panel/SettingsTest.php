<?php

use App\Filament\Pages\ManageGeneralSettings;
use App\Models\User;
use App\Settings\GeneralSettings;
use Database\Seeders\AdminUserSeeder;
use Livewire\Livewire;

it('saves general settings', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ManageGeneralSettings::class)
        ->fillForm(['site_name' => 'Örnek Site', 'support_email' => 'destek@example.com'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(GeneralSettings::class)->site_name)->toBe('Örnek Site');
});

it('rejects invalid settings', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ManageGeneralSettings::class)
        ->fillForm(['site_name' => '', 'support_email' => 'bozuk', 'default_locale' => 'xx'])
        ->call('save')
        ->assertHasFormErrors(['site_name', 'support_email', 'default_locale']);
});

it('seeds the admin idempotently from the configuration', function () {
    config(['provisioning.admin.email' => 'owner@example.com', 'provisioning.admin.password' => 'Sup3r-Secret-Pass']);

    $this->seed(AdminUserSeeder::class);
    $this->seed(AdminUserSeeder::class);

    $user = User::where('email', 'owner@example.com')->sole();
    expect($user->password)->not->toBe('Sup3r-Secret-Pass')
        ->and(Hash::check('Sup3r-Secret-Pass', $user->password))->toBeTrue()
        ->and(User::count())->toBe(1);

    $user->forceFill(['password' => Hash::make('Changed-Later-1')])->save();
    $this->seed(AdminUserSeeder::class);

    expect(Hash::check('Changed-Later-1', $user->fresh()->password))->toBeTrue();
});

it('fails to seed without admin credentials', function () {
    config(['provisioning.admin.email' => null, 'provisioning.admin.password' => null]);

    $this->seed(AdminUserSeeder::class);
})->throws(RuntimeException::class, 'ADMIN_EMAIL ve ADMIN_PASSWORD');
