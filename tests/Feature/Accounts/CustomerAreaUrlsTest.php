<?php

use App\Models\Billing\Invoice;
use App\Models\CustomerAccount;
use App\Services\Accounts\CustomerAreaUrls;
use App\Support\Panel\PanelPath;
use Tests\Support\Accounts;

$locales = ['tr', 'en', 'de', 'fr', 'nl'];

it('names the customer area in every language, without a prefix for the primary language', function (): void {
    expect(Accounts::area('home'))->toEndWith('/hesabim/')
        ->and(Accounts::area('home', 'en'))->toEndWith('/en/account/')
        ->and(Accounts::area('home', 'de'))->toEndWith('/de/konto/')
        ->and(Accounts::area('home', 'fr'))->toEndWith('/fr/compte/')
        ->and(Accounts::area('home', 'nl'))->toEndWith('/nl/account/')
        ->and(Accounts::area('invoices'))->toEndWith('/hesabim/faturalar/')
        ->and(Accounts::area('invoices', 'de'))->toEndWith('/de/konto/rechnungen/')
        ->and(Accounts::area('plan', 'fr'))->toEndWith('/fr/compte/abonnement/formule/')
        ->and(Accounts::area('return', 'nl'))->toEndWith('/nl/account/abonnement/betaalmethode/terugkeer/')
        ->and(Accounts::area('invoice', 'en', ['invoice' => 'X']))->toEndWith('/en/account/invoices/X/pdf')
        ->and(Accounts::area('download', 'tr', ['invoice' => 'X']))->toEndWith('/hesabim/indir/X');
});

it('registers every page in every language under its own route name', function (string $locale): void {
    $routes = app('router')->getRoutes();

    foreach (CustomerAreaUrls::PAGES as $page) {
        expect($routes->getByName("area.{$page}.{$locale}"))->not->toBeNull("{$page} {$locale}");
    }

    expect($routes->getByName("area.profile.update.{$locale}"))->not->toBeNull();
})->with($locales);

it('serves the area in the language of the account, private and out of the index', function (string $locale): void {
    $account = CustomerAccount::factory()->forCustomer(Accounts::customer(['locale' => $locale]))->create(['locale' => $locale]);

    $response = Accounts::actingAs($this, $account)->get(Accounts::area('home', $locale))->assertOk()
        ->assertSee('<html lang="'.$locale.'"', false)
        ->assertSee('noindex', false);

    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store')
        ->and((string) $response->getContent())->not->toContain('/billing');
})->with($locales);

it('moves an address in another language to the account language, keeping the query', function (): void {
    $account = CustomerAccount::factory()->forCustomer(Accounts::customer(['locale' => 'de']))->create(['locale' => 'de']);

    Accounts::actingAs($this, $account)
        ->get(Accounts::area('invoices', 'tr', query: ['page' => 2]))
        ->assertRedirect(Accounts::area('invoices', 'de', query: ['page' => 2]));

    $invoice = Invoice::factory()->create();
    Accounts::actingAs($this, $account)
        ->get(Accounts::area('invoice', 'en', ['invoice' => $invoice->public_id]))
        ->assertRedirect(Accounts::area('invoice', 'de', ['invoice' => $invoice->public_id]));
});

it('keeps the method of a form posted to an address in another language', function (): void {
    $account = CustomerAccount::factory()->forCustomer(Accounts::customer(['locale' => 'en']))->create(['locale' => 'en']);

    Accounts::actingAs($this, $account)->post(Accounts::area('profile', 'tr'))->assertStatus(307)
        ->assertRedirect(Accounts::area('profile', 'en'));
});

it('sends a guest to the sign-in screen of the address language', function (string $locale): void {
    $this->get(Accounts::area('invoices', $locale))->assertRedirect(Accounts::url('login', $locale));
})->with($locales);

it('redirects the old billing addresses to the account language, temporarily', function (): void {
    $account = CustomerAccount::factory()->forCustomer(Accounts::customer(['locale' => 'fr']))->create(['locale' => 'fr']);
    $invoice = Invoice::factory()->create();

    Accounts::actingAs($this, $account);
    $this->get('/billing')->assertStatus(302)->assertRedirect(Accounts::area('home', 'fr'));
    $this->get('/billing/subscription')->assertRedirect(Accounts::area('subscription', 'fr'));
    $this->get('/billing/invoices?page=3')->assertRedirect(Accounts::area('invoices', 'fr', query: ['page' => 3]));
    $this->get('/billing/invoices/'.$invoice->public_id.'/pdf')->assertRedirect(Accounts::area('invoice', 'fr', ['invoice' => $invoice->public_id]));
});

it('redirects the old billing addresses of a guest by the browser language', function (): void {
    $this->withHeader('Accept-Language', 'nl')->get('/billing/licenses')->assertRedirect(Accounts::area('licenses', 'nl'));
    $this->get('/billing/history')->assertRedirect(Accounts::area('history', 'nl'));
});

it('does not move signed downloads or unknown old addresses', function (): void {
    $this->get('/billing/download/01ARZ3NDEKTSV4RRFFQ69G5FAV?signature=x')->assertNotFound();
    $this->get('/billing/access')->assertNotFound();
    $this->get('/billing/invoices/not-an-id/pdf')->assertNotFound();
});

it('reserves the area slugs of every language so content pages cannot take them', function (): void {
    foreach (config('accounts.slugs.area') as $slug) {
        expect(PanelPath::reservedSegments())->toContain($slug);
    }
});

it('keeps the page slugs of one language apart', function (string $locale): void {
    $slugs = array_map(fn (array $row): string => $row[$locale], config('accounts.area_pages'));

    expect(array_unique($slugs))->toHaveCount(count($slugs), "{$locale} area page slugs collide");
})->with($locales);
