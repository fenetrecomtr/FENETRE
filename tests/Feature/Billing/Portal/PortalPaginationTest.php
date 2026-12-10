<?php

use App\Services\Billing\Gateways\FakeGateway;
use App\Services\Billing\Portal\PortalPages;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Support\Accounts;

/*
| Fatura ve geçmiş listeleri sayfalıdır: sayfa numarası sorguda taşınır ve aralık dışı numara güvenlidir.
*/

beforeEach(function () {
    FakeGateway::reset();
    PurchaseScenario::captureNotifications();
    config(['billing.oss.enabled' => false, 'billing.seller_country' => 'TR']);
    $scenario = new PurchaseScenario;
    $scenario->plan->forceFill(['is_purchasable' => true])->save();

    foreach (range(1, PortalPages::PER_PAGE + 3) as $purchase) {
        $scenario->purchase();
        $this->travel(1)->minutes();
    }

    $this->customer = $scenario->customer->refresh();
    Accounts::actingAsCustomer($this->customer);
});

/** Sayfadaki "sonraki sayfa" bağlantısı. */
function nextPage(string $html): ?string
{
    return preg_match('#<a class="ui-pagination-link[^"]*" href="([^"]*)" rel="next"#', $html, $found) === 1 ? html_entity_decode($found[1]) : null;
}

it('opens the second page and links back', function (string $page) {
    $next = nextPage((string) $this->get(Accounts::area($page))->assertOk()->getContent());
    parse_str((string) parse_url((string) $next, PHP_URL_QUERY), $query);

    expect($query['page'])->toBe('2')
        ->and((string) $this->get($next)->assertOk()->getContent())->toContain('rel="prev"');
})->with(['invoices', 'history']);

it('splits the invoices without repeating or losing any', function () {
    $numbers = [];

    foreach ([1, 2] as $page) {
        preg_match_all('#/faturalar/([0-9A-HJKMNP-TV-Z]{26})/pdf#i', (string) $this->get(Accounts::area('invoices', query: ['page' => $page]))->getContent(), $found);
        $numbers = [...$numbers, ...array_unique($found[1])];
    }

    expect($numbers)->toHaveCount(PortalPages::PER_PAGE + 3)
        ->and(array_unique($numbers))->toHaveCount(PortalPages::PER_PAGE + 3);
});

it('answers a page beyond the end with the last page, and a malformed page with the first', function (string $page, int $expectedPage) {
    $invoiceIds = function (string $page): array {
        preg_match_all('#/faturalar/([0-9A-HJKMNP-TV-Z]{26})/pdf#i', (string) $this->get(Accounts::area('invoices', query: ['page' => $page]))->assertOk()->assertSee('ui-pagination', false)->getContent(), $found);

        return array_values(array_unique($found[1]));
    };

    expect($invoiceIds($page))->toBe($invoiceIds((string) $expectedPage));
})->with([
    'beyond the end' => ['999', 2],
    'not a number' => ['abc', 1],
    'negative' => ['-4', 1],
]);

it('answers a history page beyond the end', function () {
    $this->get(Accounts::area('history', query: ['page' => '999']))->assertOk()->assertSee('ui-pagination', false);
});
