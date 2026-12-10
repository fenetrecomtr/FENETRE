<?php

use App\Enums\Comms\NotificationEvent;
use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseEndpoint;
use App\Enums\Licensing\ReleaseStatus;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseCheckLog;
use App\Models\LicenseModuleRequest;
use App\Models\LicenseRelease;
use App\Models\Module;
use App\Services\Integration\Jobs\NotifyReleaseCustomers;
use App\Services\Integration\Signals\LicenseSignals;
use App\Services\Licensing\Events\LicenseModuleRequested;
use App\Services\Licensing\Events\LicenseSharingSuspected;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Integration\RecordingDispatcher;

it('notifies the customer when a license is issued, once', function () {
    $recorder = RecordingDispatcher::install();

    $license = License::factory()->create(['expires_at' => now()->addYear()]);
    $license->update(['notes' => 'degisiklik']);

    expect($recorder->events())->toBe(['license.issued']);

    $context = $recorder->contextOf(NotificationEvent::LicenseIssued);

    expect($context['customer']->is($license->customer))->toBeTrue()
        ->and($context['dedupe'])->toBe('issued-'.$license->public_id)
        ->and($context['data']['license.hint'])->toBe($license->key_hint)
        ->and($context['data']['license.expires_at'])->toBe($license->expires_at->toDateString());
});

it('notifies when a license is bound to a domain for the first time but not on re-seen updates', function () {
    $license = License::factory()->create();
    $recorder = RecordingDispatcher::install();

    $activation = LicenseActivation::factory()->create(['license_id' => $license->id, 'domain' => 'erp.example.test']);
    $activation->update(['last_ip' => '10.0.0.1']);

    expect($recorder->events())->toBe(['license.activated'])
        ->and($recorder->contextOf(NotificationEvent::LicenseActivated)['data']['installation.domain'])->toBe('erp.example.test');
});

it('routes a rejected activation to the limit-reached event when the slots are full', function () {
    $license = License::factory()->create(['max_activations' => 1]);
    LicenseActivation::factory()->create(['license_id' => $license->id, 'domain' => 'one.example.test']);
    $recorder = RecordingDispatcher::install();

    LicenseCheckLog::factory()->create([
        'endpoint' => LicenseEndpoint::Activate, 'outcome' => CheckOutcome::DomainMismatch,
        'license_id' => $license->id, 'domain' => 'two.example.test',
    ]);

    expect($recorder->events())->toBe(['license.activation_limit_reached'])
        ->and($recorder->contextOf(NotificationEvent::LicenseActivationLimitReached)['data']['limit'])->toBe('1');
});

it('routes a rejected activation to the conflict event when the domain is active on another license', function () {
    $taken = License::factory()->create();
    LicenseActivation::factory()->create(['license_id' => $taken->id, 'domain' => 'shared.example.test']);
    $other = License::factory()->create(['max_activations' => 3]);
    $recorder = RecordingDispatcher::install();

    LicenseCheckLog::factory()->create([
        'endpoint' => LicenseEndpoint::Activate, 'outcome' => CheckOutcome::DomainMismatch,
        'license_id' => $other->id, 'domain' => 'shared.example.test',
    ]);

    expect($recorder->events())->toBe(['license.domain_conflict'])
        ->and($recorder->contextOf(NotificationEvent::LicenseDomainConflict)['data']['domain'])->toBe('shared.example.test');
});

it('ignores license check logs that are not rejected activations', function () {
    $license = License::factory()->create();
    $recorder = RecordingDispatcher::install();

    LicenseCheckLog::factory()->create(['license_id' => $license->id, 'endpoint' => LicenseEndpoint::Check, 'outcome' => CheckOutcome::DomainMismatch, 'domain' => 'x.example.test']);
    LicenseCheckLog::factory()->create(['license_id' => $license->id, 'endpoint' => LicenseEndpoint::Activate, 'outcome' => CheckOutcome::Active, 'domain' => 'x.example.test']);

    expect($recorder->calls)->toBe([]);
});

it('reports a sharing suspicion as a domain conflict and adds the suspension notice when the license was suspended', function () {
    $license = License::factory()->suspended()->create(['status_reason' => 'paylasim']);
    $recorder = RecordingDispatcher::install();

    event(new LicenseSharingSuspected($license, ['a.example.test', 'b.example.test', 'c.example.test'], true));

    expect($recorder->events())->toBe(['license.domain_conflict', 'license.suspended'])
        ->and($recorder->contextOf(NotificationEvent::LicenseDomainConflict)['data']['domain'])->toBe('a.example.test, b.example.test, c.example.test')
        ->and($recorder->contextOf(NotificationEvent::LicenseSuspended)['data']['reason'])->toBe('paylasim');
});

it('notifies staff of a new module request with the installation domain', function () {
    $license = License::factory()->create();
    LicenseActivation::factory()->create(['license_id' => $license->id, 'domain' => 'erp.example.test', 'status' => ActivationStatus::Active]);
    $module = Module::query()->create(['key' => 'crm', 'name' => ['tr' => 'CRM', 'en' => 'CRM']]);
    $recorder = RecordingDispatcher::install();

    LicenseModuleRequest::factory()->create(['license_id' => $license->id, 'module_id' => $module->id]);
    // Factory kaydı model olayı yaymaz; servis akışındaki olay doğrudan yayılır.
    event(new LicenseModuleRequested(LicenseModuleRequest::query()->latest('id')->firstOrFail()));

    $data = $recorder->contextOf(NotificationEvent::LicenseModuleRequested)['data'];

    expect($recorder->events())->toBe(['license.module_requested'])
        ->and($data['installation.domain'])->toBe('erp.example.test')
        ->and($data['module.name'])->toBe('CRM');
});

it('announces published and withdrawn releases to staff and queues the customer notice', function () {
    Queue::fake();
    $release = LicenseRelease::factory()->create(['channel' => 'stable']);
    $recorder = RecordingDispatcher::install();

    $release->update(['status' => ReleaseStatus::Published, 'published_at' => now()]);
    $release->update(['release_notes' => 'notlar']);
    $release->update(['status' => ReleaseStatus::Withdrawn, 'withdrawn_at' => now(), 'withdrawn_reason' => 'hata']);

    expect($recorder->events())->toBe(['release.published', 'release.withdrawn'])
        ->and($recorder->contextOf(NotificationEvent::ReleaseWithdrawn)['data']['reason'])->toBe('hata');

    Queue::assertPushed(NotifyReleaseCustomers::class, 2);
});

it('sends the release notice to customers whose channel can see the release, once per customer', function () {
    $stable = License::factory()->create(['update_channel' => 'stable']);
    $beta = License::factory()->create(['update_channel' => 'beta']);
    $suspended = License::factory()->suspended()->create(['update_channel' => 'stable']);
    foreach ([$stable, $beta, $suspended] as $license) {
        LicenseActivation::factory()->create(['license_id' => $license->id]);
    }
    $release = LicenseRelease::factory()->create(['channel' => 'beta', 'status' => ReleaseStatus::Published, 'version' => '9.9.9']);
    $recorder = RecordingDispatcher::install();

    (new NotifyReleaseCustomers($release->id, NotificationEvent::ReleasePublished))->handle(app(LicenseSignals::class));

    expect($recorder->count(NotificationEvent::ReleasePublished))->toBe(1)
        ->and($recorder->calls[0]['context']['customer']->is($beta->customer))->toBeTrue();

    $recorder->calls = [];
    $stableRelease = LicenseRelease::factory()->create(['channel' => 'stable', 'status' => ReleaseStatus::Published, 'version' => '9.9.8']);
    (new NotifyReleaseCustomers($stableRelease->id, NotificationEvent::ReleasePublished))->handle(app(LicenseSignals::class));

    expect($recorder->count(NotificationEvent::ReleasePublished))->toBe(2);
});

it('resolves a system suspension code in the recipient language instead of storing translated text', function () {
    $license = License::factory()->suspended()->create(['status_reason' => License::SYSTEM_REASON_PREFIX.'sharing_detected']);
    $manual = License::factory()->suspended()->create(['status_reason' => 'manual reason']);

    expect($license->statusReasonLabel('de'))->toBe(__('license.reasons.sharing_detected', [], 'de'))
        ->and($license->statusReasonLabel('en'))->not->toBe($license->statusReasonLabel('de'))
        ->and($manual->statusReasonLabel('de'))->toBe('manual reason');
});
