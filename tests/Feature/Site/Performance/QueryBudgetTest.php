<?php

use App\Enums\Cms\PageKind;
use App\Models\CustomerAccount;
use Tests\Feature\Site\Blog\BlogFixtures;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\SiteFixtures;
use Tests\Support\Accounts;

/*
| Sorgu bütçesi: kritik herkese açık sayfaların ve müşteri alanının istek başına veritabanı sorgusu üst sınırı.
| Üst sınırlar ölçülen değerin üzerinde pay bırakır; döngü içinde tembel yüklenen ilişki gibi N+1 gerilemeleri
| (sorgu sayısı veriyle büyür) testler yeşilken üretime gitmesin diye burada kırmızıya döner.
*/

/** İsteği çalıştırır ve harcadığı sorgu sayısını döndürür. */
function queriesOf(Closure $request): int
{
    $count = 0;
    DB::listen(function () use (&$count): void {
        $count++;
    });
    $request();

    return $count;
}

beforeEach(function () {
    config(['site.page_cache.enabled' => false]);
});

it('keeps the home page within its query budget', function () {
    SiteFixtures::everywhere(PageKind::Home, '');

    expect(queriesOf(fn () => $this->get('/')->assertOk()))->toBeLessThanOrEqual(25);
});

it('keeps the pricing page within its query budget and independent of the plan count', function () {
    PricingFixtures::plan('basic', 'Basic', ['TRY' => ['monthly' => '1000.00']], sort: 1);
    PricingFixtures::pricingPage();
    $few = queriesOf(fn () => $this->get('/fiyatlar/')->assertOk());

    foreach (range(2, 6) as $index) {
        PricingFixtures::plan("plan-{$index}", "Plan {$index}", ['TRY' => ['monthly' => '1000.00']], sort: $index);
    }

    $many = queriesOf(fn () => $this->get('/fiyatlar/')->assertOk());

    expect($few)->toBeLessThanOrEqual(45)->and($many)->toBeLessThanOrEqual($few + 3);
});

it('keeps a blog post within its query budget', function () {
    BlogFixtures::index();
    BlogFixtures::post('hello', now()->subDays(2), BlogFixtures::category('News'), BlogFixtures::author('Jane Doe'), [BlogFixtures::tag('Laravel')]);

    expect(queriesOf(fn () => $this->get('/en/blog/hello/')->assertOk()))->toBeLessThanOrEqual(45);
});

it('keeps the customer account home within its query budget', function () {
    $account = CustomerAccount::factory()->forCustomer(Accounts::customer())->create();
    $this->withHeader('Accept-Language', 'tr');

    expect(queriesOf(fn () => Accounts::actingAs($this, $account)->get('/hesabim/')->assertOk()))->toBeLessThanOrEqual(20);
});
