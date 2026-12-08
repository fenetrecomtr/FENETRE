<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationCategory;
use App\Enums\Comms\SuppressionReason;
use App\Filament\Resources\Comms\Messages\OutboundMessageResource;
use App\Filament\Resources\Comms\Messages\Pages\ListOutboundMessages;
use App\Filament\Resources\Comms\Messages\Pages\ViewOutboundMessage;
use App\Models\Comms\MessageEvent;
use App\Models\Comms\OutboundMessage;
use App\Models\User;
use App\Services\Comms\Address;
use App\Services\Comms\SuppressionService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

it('shows the log with masked recipients for roles that may view it', function () {
    $this->actingAs(User::factory()->support()->create());
    $message = OutboundMessage::factory()->create(['recipient_encrypted' => 'musteri@example.com']);

    Livewire::test(ListOutboundMessages::class)
        ->assertCanSeeTableRecords([$message])
        ->assertSee('m***@example.com')
        ->assertDontSee('musteri@example.com');
});

it('denies the log to roles without the view permission', function () {
    $this->actingAs(User::factory()->viewer()->create());

    $this->get(OutboundMessageResource::getUrl('index'))->assertForbidden();
});

it('finds a message only by the exact recipient address', function () {
    $this->actingAs(User::factory()->admin()->create());
    $match = OutboundMessage::factory()->create(['recipient_encrypted' => 'bulunacak@example.com', 'recipient_hash' => Address::hash(MessageChannel::Mail, 'bulunacak@example.com')]);
    $other = OutboundMessage::factory()->create();

    Livewire::test(ListOutboundMessages::class)
        ->searchTable('bulunacak@example.com')
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other])
        ->searchTable('bulunacak')
        ->assertCanNotSeeTableRecords([$match]);
});

it('never offers creating, editing or deleting a log record', function () {
    $this->actingAs(User::factory()->owner()->create());
    $message = OutboundMessage::factory()->create();

    expect(OutboundMessageResource::canCreate())->toBeFalse()
        ->and(OutboundMessageResource::canEdit($message))->toBeFalse()
        ->and(OutboundMessageResource::canDelete($message))->toBeFalse()
        ->and(OutboundMessageResource::canDeleteAny())->toBeFalse();
});

it('shows the event timeline and a sandboxed body on the detail page', function () {
    $this->actingAs(User::factory()->admin()->create());
    $message = OutboundMessage::factory()->create(['body_html' => '<p>Merhaba</p>']);
    MessageEvent::factory()->create(['message_id' => $message->getKey()]);

    Livewire::test(ViewOutboundMessage::class, ['record' => $message->getRouteKey()])
        ->assertSuccessful()
        ->assertSeeHtml('sandbox=""');
});

it('resends a failed message as a new record, after sudo, for admins', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $failed = OutboundMessage::factory()->status(MessageStatus::Failed)->create();

    Livewire::test(ListOutboundMessages::class)->callAction(TestAction::make('resend')->table($failed), ['sudo_password' => 'yanlis']);
    expect(OutboundMessage::query()->count())->toBe(1);

    withSudo();
    Livewire::test(ListOutboundMessages::class)->callAction(TestAction::make('resend')->table($failed));

    $copy = OutboundMessage::query()->whereKeyNot($failed->getKey())->sole();

    expect($copy->triggered_by)->toBe($admin->getKey())
        ->and($copy->recipient_encrypted)->toBe($failed->recipient_encrypted)
        ->and($copy->status)->toBe(MessageStatus::Queued)
        ->and($failed->refresh()->status)->toBe(MessageStatus::Failed);
});

it('does not give the support role the resend action', function () {
    $this->actingAs(User::factory()->support()->create());
    $failed = OutboundMessage::factory()->status(MessageStatus::Failed)->create();

    Livewire::test(ListOutboundMessages::class)->assertActionHidden(TestAction::make('resend')->table($failed));
});

it('refuses to resend delivered, purged or suppressed messages', function () {
    Queue::fake();
    $this->actingAs(User::factory()->owner()->create());
    withSudo();

    $delivered = OutboundMessage::factory()->status(MessageStatus::Delivered)->create();
    $purged = OutboundMessage::factory()->status(MessageStatus::Failed)->create(['body_text' => null, 'body_html' => null]);
    $suppressed = OutboundMessage::factory()->status(MessageStatus::Failed)->create();
    app(SuppressionService::class)->suppress(MessageChannel::Mail, $suppressed->recipient_encrypted, SuppressionReason::BounceHard);

    $page = Livewire::test(ListOutboundMessages::class);
    $page->assertActionHidden(TestAction::make('resend')->table($delivered));
    $page->callAction(TestAction::make('resend')->table($purged));
    $page->callAction(TestAction::make('resend')->table($suppressed));

    expect(OutboundMessage::query()->count())->toBe(3);
    Queue::assertNothingPushed();
});

it('reveals the full recipient only after sudo and leaves an audit trail', function () {
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner);
    $message = OutboundMessage::factory()->create(['recipient_encrypted' => 'tam.adres@example.com']);

    Livewire::test(ListOutboundMessages::class)->callAction(TestAction::make('revealRecipient')->table($message), ['sudo_password' => 'yanlis']);
    expect(Activity::query()->where('event', 'recipient_revealed')->exists())->toBeFalse();

    withSudo();
    Livewire::test(ListOutboundMessages::class)
        ->callAction(TestAction::make('revealRecipient')->table($message))
        ->assertNotified(__('comms_panel.messages.reveal.title'));

    expect(Activity::query()->where('event', 'recipient_revealed')->where('causer_id', $owner->getKey())->exists())->toBeTrue();
});

it('hides the reveal action from roles without that permission', function () {
    $this->actingAs(User::factory()->support()->create());
    $message = OutboundMessage::factory()->create();

    Livewire::test(ListOutboundMessages::class)->assertActionHidden(TestAction::make('revealRecipient')->table($message));
});

it('offers the export action only with the export permission', function () {
    $this->actingAs(User::factory()->support()->create());
    Livewire::test(ListOutboundMessages::class)->assertActionHidden('export');

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(ListOutboundMessages::class)->assertActionVisible('export');
});

it('adds a recipient to the suppression list from the log', function () {
    $this->actingAs(User::factory()->admin()->create());
    $message = OutboundMessage::factory()->create(['recipient_encrypted' => 'engelle@example.com']);

    Livewire::test(ListOutboundMessages::class)->callAction(TestAction::make('suppress')->table($message), ['note' => 'Şikayet geldi']);

    expect(app(SuppressionService::class)->isSuppressed(MessageChannel::Mail, 'engelle@example.com', NotificationCategory::Product))->toBeTrue();
});
