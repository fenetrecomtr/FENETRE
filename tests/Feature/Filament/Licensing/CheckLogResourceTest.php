<?php

use App\Enums\Licensing\CheckOutcome;
use App\Filament\Resources\Licensing\LicenseCheckLogs\LicenseCheckLogResource;
use App\Filament\Resources\Licensing\LicenseCheckLogs\Pages\ListLicenseCheckLogs;
use App\Models\LicenseCheckLog;
use App\Models\User;
use Livewire\Livewire;

it('opens per role according to the permission map', function (string $role, bool $canView) {
    test()->actingAs(User::factory()->{$role}()->create());

    expect(LicenseCheckLogResource::canViewAny())->toBe($canView);
})->with([
    'owner' => ['owner', true],
    'admin' => ['admin', true],
    'editor' => ['editor', false],
    'support' => ['support', true],
    'viewer' => ['viewer', false],
]);

it('is read only and never offers writes', function () {
    expect(array_keys(LicenseCheckLogResource::getPages()))->toBe(['index']);
});

it('filters problem calls and searches by domain', function () {
    test()->actingAs(User::factory()->admin()->create());
    $ok = LicenseCheckLog::factory()->create(['outcome' => CheckOutcome::Active, 'domain' => 'ok.example.test']);
    $bad = LicenseCheckLog::factory()->create(['outcome' => CheckOutcome::DomainMismatch, 'domain' => 'bad.example.test']);

    Livewire::test(ListLicenseCheckLogs::class)
        ->assertCanSeeTableRecords([$ok, $bad])
        ->filterTable('problems_only', true)
        ->assertCanSeeTableRecords([$bad])
        ->assertCanNotSeeTableRecords([$ok])
        ->resetTableFilters()
        ->searchTable('ok.example')
        ->assertCanSeeTableRecords([$ok])
        ->assertCanNotSeeTableRecords([$bad]);
});
