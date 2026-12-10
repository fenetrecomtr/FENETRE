<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Models\Comms\CommsTemplate;
use App\Services\Comms\TemplateRenderer;
use App\Services\Comms\TemplateSynchronizer;

beforeEach(function () {
    $this->renderer = app(TemplateRenderer::class);
});

function commsPaymentData(array $overrides = []): array
{
    return ['customer.name' => 'Ada', 'payment.amount' => '10,00 EUR', 'reason' => 'declined', 'action_url' => 'https://app.example.test/pay', ...$overrides];
}

it('renders the lang default in the requested language', function (string $locale) {
    $out = $this->renderer->render(NotificationEvent::PaymentFailed, MessageChannel::Mail, $locale, commsPaymentData());

    // Konu satırı o dile özgü çeviriden gelir; değişken değeri ('declined') dilden bağımsız olduğu için iğne olamaz.
    expect($out->locale)->toBe($locale)
        ->and($out->subject)->toBe(trans('notification_events.payment.failed.subject', [], $locale))
        ->and($out->html)->toContain('declined')
        ->and($out->text)->toContain('declined');
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('renders different subjects for different languages', function () {
    $tr = $this->renderer->render(NotificationEvent::PaymentFailed, MessageChannel::Mail, 'tr', commsPaymentData());
    $en = $this->renderer->render(NotificationEvent::PaymentFailed, MessageChannel::Mail, 'en', commsPaymentData());

    expect($tr->subject)->not->toBe($en->subject);
});

it('falls back to a default text when the language has none', function () {
    $out = $this->renderer->render(NotificationEvent::PaymentFailed, MessageChannel::Mail, 'xx', commsPaymentData());

    expect($out)->not->toBeNull()->and($out->text)->toContain('declined');
});

it('neutralises html and script injection from variables and from the template body', function () {
    app(TemplateSynchronizer::class)->sync();

    CommsTemplate::query()->where('event', 'payment.failed')->where('channel', 'mail')->each(function (CommsTemplate $t): void {
        $t->setTranslation('body', 'en', "Hi {{ customer.name }}\n\n<script>alert(1)</script> <img src=x onerror=alert(2)> [x](javascript:alert(3))");
        $t->save();
    });

    $out = $this->renderer->render(NotificationEvent::PaymentFailed, MessageChannel::Mail, 'en', commsPaymentData(['customer.name' => '<b onmouseover=alert(4)>Eve</b>']));

    expect($out->html)->not->toContain('<script')
        ->and($out->html)->not->toContain('onerror')
        ->and($out->html)->not->toContain('javascript:')
        ->and($out->html)->not->toContain('<b onmouseover')
        ->and($out->html)->toContain('Eve');
});

it('does not evaluate expressions placed in a template', function () {
    app(TemplateSynchronizer::class)->sync();

    CommsTemplate::query()->where('event', 'payment.failed')->where('channel', 'mail')->each(function (CommsTemplate $t): void {
        $t->setTranslation('body', 'en', '{{ 7*7 }} {!! system("id") !!} {{ app.key }}');
        $t->save();
    });

    $out = $this->renderer->render(NotificationEvent::PaymentFailed, MessageChannel::Mail, 'en', commsPaymentData());

    expect($out->html)->not->toContain('49')->and($out->text)->not->toContain(config('app.key'));
});

it('redacts the one-time link when asked to', function () {
    $out = $this->renderer->render(NotificationEvent::UserInvited, MessageChannel::Mail, 'en', ['role' => 'Admin', 'expires_hours' => 24, 'action_url' => 'https://app.example.test/reset/SECRET-TOKEN'], redactLink: true);

    expect($out->html)->not->toContain('SECRET-TOKEN')
        ->and($out->text)->not->toContain('SECRET-TOKEN');
});

it('keeps the sms text within the segment analysis', function () {
    $out = $this->renderer->render(NotificationEvent::SecuritySentinelTamper, MessageChannel::Sms, 'tr', []);

    expect($out)->not->toBeNull()->and($out->smsSegments)->toBeGreaterThanOrEqual(1);
});
