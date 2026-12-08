<?php

use App\Services\Billing\Gateways\Data\CheckoutItem;
use App\Services\Billing\Gateways\Data\CheckoutRequest;
use App\Services\Billing\Gateways\Exceptions\GatewayRejected;
use App\Services\Billing\Gateways\IyzicoGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'billing.gateway_routes' => ['iyzico' => ['TRY']],
        'billing.gateways.iyzico.api_key' => 'api-example',
        'billing.gateways.iyzico.secret_key' => 'secret-example',
        'billing.gateways.iyzico.base_url' => 'https://sandbox.iyzico.example',
    ]);
    Http::preventStrayRequests();
    $this->request = new CheckoutRequest(
        '01PAYMENTPUBLICID0000000', '1200.0000', 'TRY', 'a@example.com', 'tr', 'https://shop.example/ok', 'https://shop.example/no',
        [new CheckoutItem('Plan', '1200.0000')],
    );
});

it('opens a hosted payment page with a signed request and no card data', function () {
    Http::fake(['sandbox.iyzico.example/*' => Http::response(['status' => 'success', 'token' => 'tok-1', 'paymentPageUrl' => 'https://pay.example/tok-1', 'tokenExpireTime' => 1800])]);

    $session = app(IyzicoGateway::class)->createCheckout($this->request);

    expect($session->url)->toBe('https://pay.example/tok-1')->and($session->providerSessionReference)->toBe('tok-1');
    Http::assertSent(fn (Request $r): bool => str_starts_with((string) $r->header('Authorization')[0], 'IYZWSv2 ')
        && ! str_contains($r->body(), 'cardNumber')
        && str_contains($r->body(), '01PAYMENTPUBLICID0000000'));
});

it('rejects a failed initialisation as a provider rejection', function () {
    Http::fake(['sandbox.iyzico.example/*' => Http::response(['status' => 'failure', 'errorMessage' => 'nope'])]);

    expect(fn () => app(IyzicoGateway::class)->createCheckout($this->request))->toThrow(GatewayRejected::class);
});

it('supports only the routed currencies', function () {
    expect(app(IyzicoGateway::class)->supports('try'))->toBeTrue()->and(app(IyzicoGateway::class)->supports('EUR'))->toBeFalse();
});
