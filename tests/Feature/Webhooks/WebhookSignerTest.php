<?php

use App\Services\Webhooks\WebhookSecretRotator;
use App\Services\Webhooks\WebhookSigner;

require_once __DIR__.'/WebhookTestHelpers.php';

/*
| Belgelenen doğrulama algoritmasının BAĞIMSIZ uygulaması (alıcı tarafı): `WebhookSigner`'ı kullanmaz.
| İmzalanan metin "<t>.<ham gövde>", imza HMAC-SHA256 hex, başlıkta bir ya da iki `v1` değeri.
*/
function webhookReceiverVerifies(string $header, string $body, string $secret, int $now, int $tolerance = 300): bool
{
    $timestamp = null;
    $candidates = [];

    foreach (explode(',', $header) as $part) {
        $pair = explode('=', $part, 2);

        if ($pair[0] === 't') {
            $timestamp = (int) $pair[1];
        } elseif ($pair[0] === 'v1') {
            $candidates[] = $pair[1];
        }
    }

    if ($timestamp === null || abs($now - $timestamp) > $tolerance) {
        return false;
    }

    $expected = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

    return count(array_filter($candidates, fn (string $candidate): bool => hash_equals($expected, $candidate))) > 0;
}

it('matches the documented signature test vector', function (): void {
    $signer = new WebhookSigner;

    expect($signer->signature('whsec_test_vector_secret', 1700000000, '{"id":"01","type":"webhook.test"}'))
        ->toBe('308f16eadb721dcaa08dfa10b1bb351b65a145491ef70177f378414a86109fd8')
        ->and($signer->header(['whsec_test_vector_secret'], 1700000000, '{"id":"01","type":"webhook.test"}'))
        ->toBe('t=1700000000,v1=308f16eadb721dcaa08dfa10b1bb351b65a145491ef70177f378414a86109fd8');
});

it('is verified by an independent receiver implementation', function (): void {
    $signer = new WebhookSigner;
    $body = '{"hello":"dünya"}';
    $header = $signer->header(['whsec_a'], 1700000000, $body);

    expect(webhookReceiverVerifies($header, $body, 'whsec_a', 1700000100))->toBeTrue()
        ->and(webhookReceiverVerifies($header, $body.' ', 'whsec_a', 1700000100))->toBeFalse()
        ->and(webhookReceiverVerifies($header, $body, 'whsec_b', 1700000100))->toBeFalse()
        ->and(webhookReceiverVerifies($header, $body, 'whsec_a', 1700009999))->toBeFalse();

    expect($signer->verify($header, $body, 'whsec_a', now: 1700000100))->toBeTrue()
        ->and($signer->verify($header, $body, 'whsec_b', now: 1700000100))->toBeFalse();
});

it('signs with both secrets for 24 hours after rotation, then only the current one', function (): void {
    $endpoint = webhookEndpoint();
    $oldSecret = $endpoint->secret;

    $newSecret = app(WebhookSecretRotator::class)->rotate($endpoint);
    $endpoint->refresh();

    expect($newSecret)->toStartWith('whsec_')->not->toBe($oldSecret)
        ->and(app(WebhookSigner::class)->secretsFor($endpoint))->toBe([$newSecret, $oldSecret]);

    $header = app(WebhookSigner::class)->header(app(WebhookSigner::class)->secretsFor($endpoint), 1700000000, 'body');

    // Alıcı hâlâ eski anahtarı kullanıyorsa da, yeni anahtara geçtiyse de doğrular.
    expect(substr_count($header, 'v1='))->toBe(2)
        ->and(webhookReceiverVerifies($header, 'body', $oldSecret, 1700000000))->toBeTrue()
        ->and(webhookReceiverVerifies($header, 'body', $newSecret, 1700000000))->toBeTrue();

    $this->travel(25)->hours();
    $endpoint->refresh();

    expect(app(WebhookSigner::class)->secretsFor($endpoint))->toBe([$newSecret]);
});

it('stores secrets encrypted and never serializes them', function (): void {
    $endpoint = webhookEndpoint();

    $raw = DB::table('webhook_endpoints')->where('id', $endpoint->getKey())->value('secret');

    expect($raw)->not->toContain('whsec_test_secret')
        ->and($endpoint->toArray())->not->toHaveKey('secret')
        ->and(json_encode($endpoint->fresh()->toArray()))->not->toContain('whsec_test_secret');
});
