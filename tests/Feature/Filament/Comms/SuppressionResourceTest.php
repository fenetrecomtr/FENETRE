<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationCategory;
use App\Enums\Comms\SuppressionReason;
use App\Filament\Resources\Comms\Suppressions\Pages\ManageSuppressions;
use App\Filament\Resources\Comms\Suppressions\SuppressionResource;
use App\Models\Comms\Suppression;
use App\Models\User;
use App\Services\Comms\SuppressionService;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('lets an admin add an address manually', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    Livewire::test(ManageSuppressions::class)
        ->callAction('create', ['channel' => 'mail', 'address' => 'Engelli@Example.com', 'note' => 'Müşteri talebi'])
        ->assertHasNoFormErrors();

    $row = Suppression::query()->sole();

    expect($row->reason)->toBe(SuppressionReason::Manual)
        ->and($row->address_encrypted)->toBe('engelli@example.com')
        ->and($row->created_by)->toBe($admin->getKey())
        ->and(app(SuppressionService::class)->isSuppressed(MessageChannel::Mail, 'engelli@example.com', NotificationCategory::Product))->toBeTrue();
});

it('validates the address against the selected channel', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ManageSuppressions::class)
        ->callAction('create', ['channel' => 'mail', 'address' => 'bozuk-adres'])
        ->assertHasFormErrors(['address']);

    Livewire::test(ManageSuppressions::class)
        ->callAction('create', ['channel' => 'sms', 'address' => 'ornek@example.com'])
        ->assertHasFormErrors(['address']);

    expect(Suppression::query()->count())->toBe(0);
});

it('lets read-only roles view the list but not change it', function () {
    $this->actingAs(User::factory()->support()->create());
    $row = Suppression::factory()->create();

    Livewire::test(ManageSuppressions::class)
        ->assertCanSeeTableRecords([$row])
        ->assertActionHidden('create')
        ->assertActionHidden(TestAction::make('lift')->table($row));
});

it('denies the list without the view permission', function () {
    $this->actingAs(User::factory()->viewer()->create());

    $this->get(SuppressionResource::getUrl('index'))->assertForbidden();
});

it('lifts an entry without deleting it', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $row = Suppression::factory()->create(['reason' => SuppressionReason::Manual]);

    Livewire::test(ManageSuppressions::class)->callAction(TestAction::make('lift')->table($row));

    $row->refresh();

    expect($row->lifted_at)->not->toBeNull()
        ->and($row->lifted_by)->toBe($admin->getKey())
        ->and(Suppression::query()->count())->toBe(1);
});

it('asks for the password before lifting a complaint', function () {
    $this->actingAs(User::factory()->admin()->create());
    $row = Suppression::factory()->create(['reason' => SuppressionReason::Complaint]);

    Livewire::test(ManageSuppressions::class)->callAction(TestAction::make('lift')->table($row), ['sudo_password' => 'yanlis']);
    expect($row->refresh()->lifted_at)->toBeNull();

    withSudo();
    Livewire::test(ManageSuppressions::class)->callAction(TestAction::make('lift')->table($row));
    expect($row->refresh()->lifted_at)->not->toBeNull();
});

it('never offers editing or deleting an entry', function () {
    $this->actingAs(User::factory()->owner()->create());
    $row = Suppression::factory()->create();

    expect(SuppressionResource::canEdit($row))->toBeFalse()
        ->and(SuppressionResource::canDelete($row))->toBeFalse()
        ->and(SuppressionResource::canDeleteAny())->toBeFalse();
});

it('hides lifted entries under the default effective filter', function () {
    $this->actingAs(User::factory()->admin()->create());
    $active = Suppression::factory()->create();
    $lifted = Suppression::factory()->create(['lifted_at' => now()]);

    Livewire::test(ManageSuppressions::class)
        ->assertCanSeeTableRecords([$active])
        ->assertCanNotSeeTableRecords([$lifted]);
});
