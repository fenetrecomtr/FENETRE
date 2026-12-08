<?php

use App\Enums\Comms\NotificationEvent;
use App\Services\Comms\DispatchResult;
use App\Services\Comms\NotificationDispatcher;
use App\Services\Integration\SignalSender;
use Tests\Feature\Integration\RecordingDispatcher;

it('passes an event with the same dedupe key only once', function () {
    $recorder = RecordingDispatcher::install();
    $sender = app(SignalSender::class);

    expect($sender->send(NotificationEvent::LicenseExpiring, ['dedupe' => 'a']))->toBeTrue()
        ->and($sender->send(NotificationEvent::LicenseExpiring, ['dedupe' => 'a']))->toBeFalse()
        ->and($sender->send(NotificationEvent::LicenseExpiring, ['dedupe' => 'b']))->toBeTrue()
        ->and($sender->send(NotificationEvent::LicenseExpired, ['dedupe' => 'a']))->toBeTrue()
        ->and($recorder->count(NotificationEvent::LicenseExpiring))->toBe(2);
});

it('always passes events that carry no dedupe key', function () {
    $recorder = RecordingDispatcher::install();

    app(SignalSender::class)->send(NotificationEvent::SystemBackupFailed, []);
    app(SignalSender::class)->send(NotificationEvent::SystemBackupFailed, []);

    expect($recorder->calls)->toHaveCount(2);
});

it('releases the dedupe lock when the pipeline fails so the next attempt can deliver', function () {
    $failing = new class extends NotificationDispatcher
    {
        public function __construct() {}

        public function dispatch(NotificationEvent|string $event, array $context = []): DispatchResult
        {
            throw new RuntimeException('smtp down');
        }
    };
    app()->instance(NotificationDispatcher::class, $failing);

    expect(app(SignalSender::class)->send(NotificationEvent::LicenseExpiring, ['dedupe' => 'retry']))->toBeFalse();

    $recorder = RecordingDispatcher::install();

    expect(app(SignalSender::class)->send(NotificationEvent::LicenseExpiring, ['dedupe' => 'retry']))->toBeTrue()
        ->and($recorder->calls)->toHaveCount(1);
});

it('treats a swallowed pipeline failure as not delivered', function () {
    app()->instance(NotificationDispatcher::class, new class extends NotificationDispatcher
    {
        public function __construct() {}

        public function dispatch(NotificationEvent|string $event, array $context = []): DispatchResult
        {
            return DispatchResult::failure();
        }
    });

    expect(app(SignalSender::class)->send(NotificationEvent::LicenseExpiring, ['dedupe' => 'x']))->toBeFalse();
});
