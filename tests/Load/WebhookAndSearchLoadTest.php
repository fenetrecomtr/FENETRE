<?php

use App\Enums\Cms\PageKind;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Licensing\Licenses\Pages\ListLicenses;
use App\Filament\Resources\Support\Tickets\Pages\ListTickets;
use App\Livewire\Search\CommandPalette;
use App\Models\Billing\PaymentEvent;
use App\Models\Customer;
use App\Models\License;
use App\Models\Support\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\Feature\Monitoring\Status\StatusFixtures;
use Tests\Feature\Site\Blog\BlogFixtures;
use Tests\Feature\Site\Search\SearchFixtures;
use Tests\Feature\Site\SiteFixtures;
use Tests\Support\Security\Measure;
use Tests\TestCase;

require_once __DIR__.'/../Feature/Monitoring/Status/StatusFixtures.php';

uses(TestCase::class, RefreshDatabase::class);

/*
| Webhook yığını, panel liste N+1 sayaçları, arama ve herkese açık SSR sayfaları için küçük ölçekli yük testleri (süreç içi).
*/

beforeEach(fn () => $this->limits = require __DIR__.'/thresholds.php');

/** Fabrikası olmayan müşteri modeli için hızlı toplu kayıt. */
function seedCustomers(int $count): void
{
    foreach (range(1, $count) as $_) {
        Customer::query()->create(['type' => 'organization', 'name' => 'Load '.Str::random(6), 'email' => Str::random(8).'@example.test', 'locale' => 'tr']);
    }
}

/** Stripe biçimli geçerli imzalı gövde (bilinmeyen türde olay: yalnız kaydedilir). */
function signedStripePost(string $eventId, string $secret): TestResponse
{
    $body = json_encode(['id' => $eventId, 'type' => 'customer.created', 'created' => time(), 'data' => ['object' => ['id' => 'cus_load']]]);
    $at = time();

    return test()->call('POST', '/hooks/payments/stripe', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => 't='.$at.',v1='.hash_hmac('sha256', $at.'.'.$body, $secret)], $body);
}

describe('webhook burst', function () {
    beforeEach(function () {
        Http::preventStrayRequests();
        config(['billing.gateways.stripe.secret_key' => 'sk_test_load', 'billing.gateways.stripe.webhook_secret' => 'whsec_load_test', 'billing.gateway_routes' => ['stripe' => ['TRY', 'EUR']], 'billing.live_mode' => false, 'billing.webhook.rate_limit_per_minute' => 1000]);
    });

    it('records one event for sixty identical deliveries and never answers 5xx', function () {
        $statuses = [];

        foreach (range(1, $this->limits['webhook_burst_requests']) as $_) {
            $statuses[] = signedStripePost('evt_load_same', 'whsec_load_test')->getStatusCode();
        }

        expect(count(array_filter($statuses, fn (int $status): bool => $status >= 500)))->toBe($this->limits['webhook_burst_max_5xx'])
            ->and($statuses[0])->toBe(200)
            ->and(PaymentEvent::query()->count())->toBe(1);
    })->group('load');

    it('keeps the per-event cost flat across sixty distinct events', function () {
        $first = Measure::queries(fn () => signedStripePost('evt_load_0', 'whsec_load_test'));
        $timings = Measure::timings(fn (int $i) => signedStripePost('evt_load_'.$i, 'whsec_load_test')->assertSuccessful(), 60);
        $last = Measure::queries(fn () => signedStripePost('evt_load_last', 'whsec_load_test'));

        expect($last)->toBeLessThanOrEqual($first + 2)->and(Measure::percentile($timings, 95))->toBeLessThan(400);
    })->group('load');

    it('rate limits an unsigned flood without server errors', function () {
        config(['billing.webhook.rate_limit_per_minute' => 30]);
        $statuses = array_map(fn (): int => $this->call('POST', '/hooks/payments/stripe', [], [], [], ['CONTENT_TYPE' => 'application/json'], '{}')->getStatusCode(), range(1, 80));

        expect($statuses)->toContain(429)->and(count(array_filter($statuses, fn (int $status): bool => $status >= 500)))->toBe(0);
    })->group('load');
});

describe('panel list N+1 counters', function () {
    it('keeps the list query count flat when rows grow from five to thirty', function (string $page, Closure $seed) {
        $this->actingAs(User::factory()->owner()->create());

        $seed(5);
        Livewire::test($page)->assertSuccessful(); // ısınma
        $small = Measure::queries(fn () => Livewire::test($page)->assertSuccessful());

        $seed($this->limits['list_query_growth_rows']);
        $large = Measure::queries(fn () => Livewire::test($page)->assertSuccessful());

        expect($large - $small)->toBeLessThanOrEqual($this->limits['list_query_growth_allowed'], "{$page}: {$small} -> {$large} queries");
    })->with([
        'customers' => [ListCustomers::class, fn (int $n) => seedCustomers($n)],
        'licenses' => [ListLicenses::class, fn (int $n) => License::factory()->count($n)->create()],
        'tickets' => [ListTickets::class, fn (int $n) => Ticket::factory()->count($n)->create()],
    ])->group('load');
});

describe('search and public pages', function () {
    it('answers command palette and site search within the query and time budget', function () {
        $this->actingAs(User::factory()->owner()->create());
        seedCustomers(20);
        SiteFixtures::everywhere(PageKind::Contact, 'contact');
        SearchFixtures::searchPage();

        $palette = Measure::timings(fn (int $i) => Livewire::test(CommandPalette::class)->set('query', 'ac'.$i)->assertSuccessful(), 30);
        $site = Measure::timings(fn (int $i) => $this->get('/search/?q=contact'.$i)->assertOk(), 30);
        $queries = Measure::queries(fn () => Livewire::test(CommandPalette::class)->set('query', 'a'));

        expect(Measure::percentile($palette, 95))->toBeLessThan($this->limits['search_p95_ms'])
            ->and(Measure::percentile($site, 95))->toBeLessThan($this->limits['search_p95_ms'])
            ->and($queries)->toBeLessThanOrEqual($this->limits['search_max_queries']);
    })->group('load');

    it('serves the blog listing page quickly within the query budget', function () {
        BlogFixtures::index();
        foreach (range(1, 12) as $i) {
            BlogFixtures::post("load-yazi-{$i}");
        }
        SiteFixtures::everywhere(PageKind::Contact, 'contact');
        $this->get('/blog/')->assertOk();

        $timings = Measure::timings(fn () => $this->get('/blog/')->assertOk(), 40);
        $warm = Measure::queries(fn () => $this->get('/blog/')->assertOk());

        expect(Measure::percentile($timings, 95))->toBeLessThan($this->limits['public_page_p95_ms'])
            ->and($warm)->toBeLessThanOrEqual($this->limits['public_page_max_queries']);
    })->group('load');

    it('keeps blog listing queries flat as posts grow (no N+1 in the cards)', function () {
        BlogFixtures::index();
        BlogFixtures::post('load-seed');
        $this->get('/blog/')->assertOk();
        $small = Measure::queries(fn () => $this->get('/blog/')->assertOk());

        foreach (range(1, 15) as $i) {
            BlogFixtures::post("load-more-{$i}");
        }
        // Yeni yazılar site önbelleğini geçersiz kılar; ölçüm de ilk istek gibi ısıtılmış durumda yapılır.
        $this->get('/blog/')->assertOk();
        $large = Measure::queries(fn () => $this->get('/blog/')->assertOk());

        expect($large - $small)->toBeLessThanOrEqual(2);
    })->group('load');

    it('serves the status page and the API ping under a sequential burst without errors', function () {
        // Sayfa varsayılan olarak kapalıdır (404); gerçek sayfanın çizildiği durumda ölçülür.
        StatusFixtures::enable();
        $statuses = [];

        Measure::timings(function () use (&$statuses): void {
            $statuses[] = $this->get('/api/v1/ping')->getStatusCode();
            $statuses[] = $this->get('/status')->getStatusCode();
        }, 50);

        expect(array_unique($statuses))->toBe([200]);
    })->group('load');
});
