<?php

use App\Models\Billing\Invoice;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Support\Ticket;
use App\Services\Billing\Gateways\FakeGateway;
use App\Services\Support\Portal\AccessTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Feature\Support\Portal\PortalTestHelpers;
use Tests\Feature\Support\SupportTestHelpers;
use Tests\Support\Accounts;
use Tests\Support\Billing\BillingFixtures;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/*
| Yatay ayrıcalık ve IDOR: bir müşterinin bileti, faturası, aboneliği veya lisansı başka bir müşteriye açılmamalı.
| Kimlik (ULID) tahmini ve çapraz belirteç/bağlantı kullanımı hem reddedilmeli hem de varlık bilgisini sızdırmamalı.
*/

describe('support portal', function () {
    beforeEach(function () {
        SupportTestHelpers::defaultQueue();
        SupportTestHelpers::recordNotifications();
    });

    it('never opens a ticket with another ticket\'s token, and answers every miss with the same page', function () {
        [$mine, $myToken] = PortalTestHelpers::ticketWithToken('ada@example.com', ['subject' => 'Ada gizli konu']);
        [$theirs, $theirToken] = PortalTestHelpers::ticketWithToken('bob@example.com', ['subject' => 'Bob gizli konu']);

        $crossed = $this->get(PortalTestHelpers::ticketUrl($theirs, $myToken));
        $missing = $this->get(route('support.portal.ticket', ['ticketRef' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'token' => $myToken]));
        $numeric = $this->get(route('support.portal.ticket', ['ticketRef' => (string) $theirs->getKey(), 'token' => $theirToken]));

        foreach ([$crossed, $missing, $numeric] as $response) {
            $response->assertForbidden()->assertDontSee('Bob gizli konu')->assertDontSee('bob@example.com');
        }

        // Gövde, yansıtılan adres ve Livewire stil bloğu gibi istek başına parçalar içerir; ayrım göstergesi olarak sayfa başlığı karşılaştırılır.
        $title = fn ($response): string => (string) preg_match('/<title>(.*?)<\/title>/s', $response->getContent(), $m) === '1' ? $m[1] : '';
        expect($title($crossed))->toBe($title($missing))->toBe($title($numeric));
        PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($mine, $myToken))->assertOk();
    });

    it('does not let a ticket or lookup token read another requester\'s tickets', function () {
        [, $adaToken] = PortalTestHelpers::ticketWithToken('ada@example.com');
        [$bobTicket] = PortalTestHelpers::ticketWithToken('bob@example.com');
        $adaLookup = app(AccessTokenService::class)->issueLookup('ada@example.com');

        $this->get(route('support.portal.ticket', ['ticketRef' => $bobTicket->public_id, 'token' => $adaLookup]))->assertForbidden();
        $this->get(route('support.portal.tickets', ['token' => $adaToken]))->assertForbidden();
        PortalTestHelpers::follow($this, route('support.portal.tickets', ['token' => $adaLookup]))->assertOk()->assertDontSee('bob@example.com');
    });

    it('does not let a token download an attachment of a foreign ticket', function () {
        [, $adaToken] = PortalTestHelpers::ticketWithToken('ada@example.com');

        $this->get(route('support.portal.attachment', ['media' => '00000000-0000-0000-0000-000000000000', 'token' => $adaToken]))->assertNotFound();
        $this->get(route('support.portal.attachment', ['media' => '../../.env', 'token' => $adaToken]))->assertNotFound();
    });

    it('keeps the token out of the page cache and the referrer', function () {
        [$ticket, $token] = PortalTestHelpers::ticketWithToken();

        $response = PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $token))->assertOk();

        expect((string) $response->headers->get('Cache-Control'))->toContain('no-store')
            ->and($response->headers->get('Referrer-Policy'))->toBe('no-referrer');
    });
});

describe('billing portal', function () {
    beforeEach(function () {
        FakeGateway::reset();
        PurchaseScenario::captureNotifications();
        $this->scenario = new PurchaseScenario;
        $this->scenario->plan->forceFill(['is_purchasable' => true])->save();
        ['subscription' => $this->subscription, 'payment' => $payment] = $this->scenario->purchase();
        $this->customer = $this->scenario->customer->refresh();
        $this->invoice = Invoice::query()->findOrFail($payment->invoice_id);
        Accounts::actingAsCustomer($this->customer);

        $this->scenario->customer = BillingFixtures::customer('TR', '2222222222', 'Diğer Müşteri A.Ş.');
        ['subscription' => $this->foreignSubscription, 'payment' => $foreignPayment] = $this->scenario->purchase();
        $this->foreignCustomer = $this->scenario->customer->refresh();
        $this->foreignInvoice = Invoice::query()->findOrFail($foreignPayment->invoice_id);
    });

    it('serves another customer\'s invoice, subscription or payment method only as 404', function () {
        $this->get(Accounts::area('invoice', params: ['invoice' => $this->foreignInvoice->public_id]))->assertNotFound();
        $this->post(Accounts::area('cancel'), ['subscription' => $this->foreignSubscription->public_id])->assertNotFound();
        $this->post(Accounts::area('plan'), ['subscription' => $this->foreignSubscription->public_id, 'plan' => 'pro'])->assertNotFound();

        expect($this->foreignSubscription->refresh()->cancel_at_period_end)->toBeFalse();
    });

    it('rejects an invoice id that is numeric, an internal key or a guessed ulid without leaking existence', function (string $invoice) {
        $response = $this->get(Accounts::area('invoice', params: ['invoice' => $invoice]));

        // Yönlendirme ya da 403 varlık hakkında ipucu verir; yalnız "yok" yanıtı (404) kabul edilir.
        $response->assertNotFound();
        $response->assertDontSee($this->foreignInvoice->number);
    })->with(['numeric' => '1', 'guess' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'traversal' => '..%2F..%2F.env']);

    it('refuses payment and return pages without or with a tampered signature', function (string $route) {
        $order = $this->scenario->placeOrder();
        $parameters = ['order' => $order->public_id];

        $this->get(route($route, $parameters))->assertForbidden();
        $this->get(route($route, $parameters).'?signature=deadbeef&expires='.(time() + 3600))->assertForbidden();
    })->with(['billing.pay', 'billing.checkout.return', 'billing.checkout.cancelled']);

    it('refuses an unsigned or tampered invoice download', function () {
        $url = Accounts::area('download', params: ['invoice' => $this->foreignInvoice->public_id]);

        $this->get($url)->assertForbidden();
        $this->get($url.'?signature=deadbeef&expires='.(time() + 3600))->assertForbidden();
    });
});

describe('erp support api', function () {
    beforeEach(function () {
        SupportTestHelpers::defaultQueue();
        SupportTestHelpers::recordNotifications();
    });

    /** @return array{key: string, domain: string} */
    function erpIdentity(string $domain): array
    {
        $license = License::factory()->create();
        LicenseActivation::factory()->create(['license_id' => $license->getKey(), 'domain' => $domain]);

        return ['key' => $license->key, 'domain' => $domain];
    }

    it('lets a license reach only its own tickets; a foreign ticket looks identical to a missing one', function () {
        $alice = erpIdentity('alice.example.test');
        $mallory = erpIdentity('mallory.example.test');

        $opened = $this->postJson('/api/support/v1/tickets', [...$alice, 'subject' => 'Alice private subject', 'message' => 'Alice private message body', 'contact_name' => 'Alice', 'contact_email' => 'alice@example.test'])->assertCreated();
        $publicId = $opened->json('ticket.public_id');

        $foreign = $this->postJson("/api/support/v1/tickets/{$publicId}/messages", $mallory);
        $reply = $this->postJson("/api/support/v1/tickets/{$publicId}/replies", [...$mallory, 'message' => 'injected reply']);
        $missing = $this->postJson('/api/support/v1/tickets/01ARZ3NDEKTSV4RRFFQ69G5FAV/messages', $mallory);

        expect($foreign->getStatusCode())->toBe($missing->getStatusCode())->toBe(404)
            ->and($reply->getStatusCode())->toBe(404)
            ->and($foreign->json('error.code'))->toBe($missing->json('error.code'))
            ->and($foreign->getContent())->not->toContain('Alice private');

        expect(Ticket::query()->where('public_id', $publicId)->firstOrFail()->messages()->count())->toBe(1);
    });

    it('answers a wrong key, a wrong domain and a foreign domain with the same refusal', function () {
        $alice = erpIdentity('alice2.example.test');
        $bob = erpIdentity('bob2.example.test');
        $bodies = [
            'wrong key' => ['key' => 'AAAAA-BBBBB-CCCCC-DDDDD-EEEEE', 'domain' => $alice['domain']],
            'wrong domain' => ['key' => $alice['key'], 'domain' => 'attacker.example.test'],
            'foreign domain' => ['key' => $alice['key'], 'domain' => $bob['domain']],
        ];

        $answers = collect($bodies)->map(fn (array $auth) => $this->postJson('/api/support/v1/tickets/status', $auth));

        expect($answers->map->getStatusCode()->unique()->all())->toHaveCount(1)
            ->and($answers->map(fn ($response) => $response->json('error.code'))->unique()->all())->toHaveCount(1);
    });
});
