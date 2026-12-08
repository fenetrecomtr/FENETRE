<?php

use App\Enums\Monitoring\ProbeFailure;
use App\Models\Api\WebhookDelivery;
use App\Models\Api\WebhookEndpoint;
use App\Services\Monitoring\Probe\HostResolver;
use App\Services\Monitoring\Probe\ProbeException;
use App\Services\Monitoring\Probe\SsrfGuard;
use App\Services\Webhooks\DeliverWebhookJob;
use App\Services\Webhooks\EndpointDisabledNotifier;
use App\Services\Webhooks\UnsafeWebhookUrl;
use App\Services\Webhooks\WebhookEndpointService;
use App\Services\Webhooks\WebhookSigner;
use App\Services\Webhooks\WebhookUrlGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Security\Payloads;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

require_once __DIR__.'/../../Feature/Webhooks/WebhookTestHelpers.php';

/*
| SSRF: sunucunun yöneticinin/ziyaretçinin verdiği adrese istek atması (webhook hedefi, izleme hedefi). Hiçbir iç ağ,
| geri döngü, bulut meta veri, ek şema, kimlik bilgili ya da sıra dışı port adresi kabul edilmemeli; yönlendirme izlenmemeli.
*/

/** Sabit bir DNS cevabı veren izleme çözümleyicisi. */
function fixedResolver(array $ips): HostResolver
{
    return new class($ips) implements HostResolver
    {
        public function __construct(private readonly array $ips) {}

        public function resolve(string $host): array
        {
            return $this->ips;
        }
    };
}

it('rejects every known SSRF target shape as a webhook destination', function (string $name, string $url) {
    // Ad çözümü yapılabilen adlar iç IP'ye çözülür (DNS yeniden bağlama senaryosu).
    $guard = new WebhookUrlGuard(fn (string $host): array => ['127.0.0.1']);

    expect(fn () => $guard->resolve($url))->toThrow(UnsafeWebhookUrl::class, '', "{$name} was accepted");
})->with(fn () => collect(Payloads::ssrfTargets())->map(fn (string $url, string $name): array => [$name, $url])->all());

it('treats numeric-form hosts as names and still blocks them whatever the resolver answers', function (string $url) {
    // Sayısal biçimler (sekizlik/onluk/onaltılık) IP olarak ayrıştırılmaz; ad olarak çözümleyiciye gider ve cevap iç ağsa reddedilir.
    $guard = new WebhookUrlGuard(fn (string $host): array => ['127.0.0.1']);

    expect(fn () => $guard->resolve($url))->toThrow(UnsafeWebhookUrl::class);
})->with(['https://0177.0.0.1/x', 'https://2130706433/x', 'https://0x7f000001/x', 'https://127.1/x']);

it('refuses to create an endpoint with an unsafe URL and stores nothing', function (string $url) {
    webhookUseResolver(fn (): array => ['10.0.0.9']);

    expect(fn () => app(WebhookEndpointService::class)->create(['name' => 'Evil', 'url' => $url], ['payment.succeeded']))->toThrow(UnsafeWebhookUrl::class);
    expect(WebhookEndpoint::query()->count())->toBe(0);
})->with(['https://internal.example.test/hook', 'https://169.254.169.254/latest', 'http://example.test/hook']);

it('re-validates the destination at delivery time and never calls a destination that became private', function () {
    Queue::fake();
    Http::preventStrayRequests();
    webhookUseResolver();
    $endpoint = webhookEndpoint();
    $delivery = webhookDelivery($endpoint);

    // Kayıttan sonra DNS iç ağa çevrildi: teslimat anında yeniden doğrulanır.
    app()->instance(WebhookUrlGuard::class, new WebhookUrlGuard(fn (): array => ['192.168.0.7']));
    (new DeliverWebhookJob($delivery->getKey()))->handle(app(WebhookUrlGuard::class), app(WebhookSigner::class), app(EndpointDisabledNotifier::class));

    Http::assertNothingSent();
    expect($delivery->refresh()->status)->toBe(WebhookDelivery::STATUS_ABANDONED)
        ->and($endpoint->refresh()->is_active)->toBeFalse();
});

it('does not follow redirects from a webhook destination (no redirect-to-metadata pivot)', function () {
    Queue::fake();
    webhookUseResolver();
    Http::fake([
        'hooks.example.test/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data/']),
        '*' => Http::response('SECRET-METADATA', 200),
    ]);
    $delivery = webhookDelivery(webhookEndpoint());

    (new DeliverWebhookJob($delivery->getKey()))->handle(app(WebhookUrlGuard::class), app(WebhookSigner::class), app(EndpointDisabledNotifier::class));

    Http::assertSentCount(1);
    expect($delivery->refresh()->response_body ?? '')->not->toContain('SECRET-METADATA');
});

it('blocks every private, loopback, metadata and internal-name host for monitoring probes', function (string $host) {
    $guard = new SsrfGuard(fixedResolver(['93.184.216.34']));

    expect(fn () => $guard->assertPublicAddress($host))->toThrow(ProbeException::class);
})->with([
    'localhost' => 'localhost',
    'dot localhost' => 'app.localhost',
    'dot internal' => 'db.internal',
    'dot local' => 'printer.local',
    'dot home arpa' => 'nas.home.arpa',
    'ipv4 loopback' => '127.0.0.1',
    'ipv4 private' => '10.1.2.3',
    'ipv4 metadata' => '169.254.169.254',
    'ipv4 cgnat' => '100.64.9.9',
    'ipv6 loopback' => '::1',
    'ipv6 ula' => 'fd12:3456::1',
    'ipv4-mapped metadata' => '::ffff:169.254.169.254',
    'nat64 loopback' => '64:ff9b::7f00:1',
    'trailing dot localhost' => 'localhost.',
]);

it('blocks a probe host whose DNS answer mixes public and private addresses', function (array $answer) {
    $guard = new SsrfGuard(fixedResolver($answer));

    try {
        $guard->assertPublicAddress('rebind.example.test');
        $failure = null;
    } catch (ProbeException $exception) {
        $failure = $exception->failure ?? null;
    }

    expect($failure)->toBe(ProbeFailure::BlockedTarget);
})->with([
    'private only' => [['10.0.0.1']],
    'public then private' => [['93.184.216.34', '10.0.0.1']],
    'private then public' => [['127.0.0.1', '93.184.216.34']],
    'ipv6 ula' => [['93.184.216.34', 'fd00::5']],
]);

it('never honors the allow-private override in production', function () {
    config(['monitoring.allow_private_targets' => true]);
    app()->detectEnvironment(fn (): string => 'production');

    expect((new SsrfGuard(fixedResolver(['10.0.0.1'])))->allowPrivate())->toBeFalse();
    expect(fn () => (new SsrfGuard(fixedResolver(['10.0.0.1'])))->assertPublicAddress('intranet.example.test'))->toThrow(ProbeException::class);
});
