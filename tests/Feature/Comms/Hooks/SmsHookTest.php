<?php

use App\Enums\Comms\MessageEventType;
use App\Models\Comms\OutboundMessage;
use App\Services\Comms\Drivers\HttpSmsGateway;
use App\Services\Comms\Transport\DeliveryReport;
use App\Services\Comms\Transport\SmsGatewayManager;
use App\Services\Comms\Transport\SmsMessage;
use App\Services\Comms\Transport\SmsResult;
use Illuminate\Http\Request;

beforeEach(function () {
    app(SmsGatewayManager::class)->register('pushy', fn () => new class extends HttpSmsGateway
    {
        public function name(): string
        {
            return 'pushy';
        }

        public function send(SmsMessage $message): SmsResult
        {
            return SmsResult::accepted('pushy', 'x');
        }

        public function supportsPush(): bool
        {
            return true;
        }

        public function parseCallback(Request $request): ?DeliveryReport
        {
            return $request->header('X-Sig') === 'good'
                ? new DeliveryReport((string) $request->input('id'), MessageEventType::Delivered, 'pushy-'.$request->input('id'))
                : null;
        }

        public function validateConfiguration(): array
        {
            return [];
        }
    });
    $this->message = OutboundMessage::factory()->sms()->create(['status' => 'sent', 'driver' => 'pushy', 'provider_message_id' => 'P1']);
});

it('accepts a verified delivery callback once', function () {
    $this->postJson('/hooks/comms/sms/pushy', ['id' => 'P1'], ['X-Sig' => 'good'])->assertAccepted();
    $this->postJson('/hooks/comms/sms/pushy', ['id' => 'P1'], ['X-Sig' => 'good'])->assertAccepted();

    expect($this->message->fresh()->status->value)->toBe('delivered')
        ->and($this->message->events()->where('type', 'delivered')->count())->toBe(1);
});

it('rejects an invalid callback', function () {
    $this->postJson('/hooks/comms/sms/pushy', ['id' => 'P1'], ['X-Sig' => 'bad'])->assertUnauthorized();

    expect($this->message->fresh()->status->value)->toBe('sent');
});

it('hides drivers that do not push and unknown drivers', function () {
    $this->postJson('/hooks/comms/sms/log', [])->assertNotFound();
    $this->postJson('/hooks/comms/sms/unknown', [])->assertNotFound();
});
