<?php

use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Licensing\Licenses\Pages\ListLicenses;
use App\Filament\Resources\Support\Tickets\Pages\ListTickets;
use App\Livewire\Search\CommandPalette;
use App\Models\Customer;
use App\Models\User;
use App\Services\Api\ApiScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Symfony\Component\Finder\Finder;
use Tests\Support\Security\Payloads;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

require_once __DIR__.'/../../Feature/Api/ApiTestHelpers.php';

/*
| SQL enjeksiyonu: filtre/arama/sıralama/sayfalama parametreleri bağlı değişkenlerle işlenmeli. Her saldırı yükünde
| 5xx yok, veritabanı hatası ayrıntısı yok, veri değişikliği yok ve zaman tabanlı yükler yanıtı geciktirmiyor.
*/

/** Veri bütünlüğü anlık görüntüsü: tablo satır sayıları. */
function rowCounts(): array
{
    return collect(['users', 'customers', 'licenses', 'plans', 'activity_log'])
        ->filter(fn (string $table): bool => Schema::hasTable($table))
        ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])
        ->all();
}

dataset('sql', fn () => array_map(fn (string $payload): array => [$payload], Payloads::sql()));

it('keeps API list parameters bound: no 500, no SQL error text, no row changes', function (string $payload) {
    $owner = User::factory()->owner()->create();
    $token = apiToken($owner, [ApiScope::Access, ApiScope::CustomersRead, ApiScope::LicensesRead, ApiScope::TicketsRead, ApiScope::PaymentsRead]);
    Customer::query()->create(['type' => 'organization', 'name' => 'Visible', 'email' => 'v@example.test', 'locale' => 'tr']);
    $before = rowCounts();
    $started = microtime(true);

    foreach (['customers', 'licenses', 'tickets', 'payments'] as $resource) {
        foreach (['status', 'type', 'updated_since', 'cursor', 'per_page', 'sort', 'filter[name]', 'q'] as $parameter) {
            $response = $this->getJson('/api/v1/'.$resource.'?'.http_build_query([$parameter => $payload]), apiHeaders($token));

            expect($response->getStatusCode())->toBeLessThan(500, "{$resource}?{$parameter}")
                ->and($response->getContent())->not->toMatch('/SQLSTATE|syntax error|mysql|QueryException/i');
        }
    }

    expect(rowCounts())->toBe($before)->and(microtime(true) - $started)->toBeLessThan(15.0);
})->with('sql');

it('keeps panel table search, sort and filter state bound', function (string $page, string $payload) {
    $this->actingAs(User::factory()->owner()->create());
    Customer::query()->create(['type' => 'organization', 'name' => 'Visible', 'email' => 'v@example.test', 'locale' => 'tr']);
    $before = rowCounts();

    $component = Livewire::test($page)->set('tableSearch', $payload);
    $component->assertSuccessful();

    foreach (['name', 'status', 'created_at', $payload] as $column) {
        try {
            $component->call('sortTable', $column)->assertSuccessful();
        } catch (Throwable $exception) {
            // Tanımsız sütun adı reddedilebilir; reddin SQL hatası olmaması gerekir.
            expect($exception->getMessage())->not->toMatch('/SQLSTATE|syntax error/i');
        }
    }

    expect(rowCounts())->toBe($before);
})->with(function () {
    foreach ([ListCustomers::class, ListLicenses::class, ListTickets::class] as $page) {
        foreach (Payloads::sql() as $payload) {
            yield [$page, $payload];
        }
    }
});

it('keeps the global command palette and the public site search bound', function (string $payload) {
    $this->actingAs(User::factory()->owner()->create());
    $before = rowCounts();

    Livewire::test(CommandPalette::class)->set('query', $payload)->assertSuccessful();

    foreach (['/search/', '/en/search/', '/search/suggest/'] as $path) {
        $response = $this->get($path.'?'.http_build_query(['q' => $payload]));

        expect($response->getStatusCode())->toBeLessThan(500, $path)
            ->and($response->getContent())->not->toMatch('/SQLSTATE|syntax error|QueryException/i');
    }

    expect(rowCounts())->toBe($before);
})->with('sql');

it('keeps unauthenticated lookups bound (status subscription, support lookup, billing access)', function (string $payload) {
    $before = rowCounts();

    foreach ([
        ['POST', '/status/subscriptions', ['email' => $payload]],
        ['POST', '/sifremi-unuttum/', ['email' => $payload]],
        ['POST', '/giris/', ['email' => $payload, 'password' => $payload]],
        ['GET', '/support/tickets?token='.urlencode($payload), []],
        ['GET', '/support/tickets/'.urlencode($payload).'?token='.urlencode($payload), []],
        ['GET', '/support/csat/'.urlencode($payload), []],
    ] as [$method, $uri, $data]) {
        $response = $this->call($method, $uri, $data);

        expect($response->getStatusCode())->toBeLessThan(500, "{$method} {$uri}");
    }

    expect(rowCounts())->toBe($before);
})->with('sql');

it('contains no raw SQL fragment built from request input (static scan)', function () {
    $violations = [];
    $rawCall = '/(whereRaw|orderByRaw|selectRaw|havingRaw|groupByRaw|DB::raw|DB::select|DB::statement|DB::unprepared)\s*\(([^;]*)/s';

    foreach ((new Finder)->files()->in([app_path(), base_path('routes')])->name('*.php') as $file) {
        if (preg_match_all($rawCall, $file->getContents(), $matches, PREG_SET_ORDER) === 0) {
            continue;
        }

        foreach ($matches as $match) {
            // Birleştirme ile gelen istek girdisi: `$request`, `request(`, `->input(`, `->query(`, `$search`.
            if (preg_match('/\$request|request\(|->input\(|->query\(|\$search|\$term|\$keyword|\$_(GET|POST|REQUEST)/', $match[2]) === 1) {
                $violations[] = $file->getRelativePathname().': '.trim(substr($match[0], 0, 90));
            }
        }
    }

    expect($violations)->toBe([]);
});

it('uses only literal table names in DB::unprepared and DB::statement outside migrations', function () {
    $hits = [];

    foreach ((new Finder)->files()->in(app_path())->name('*.php') as $file) {
        if (preg_match('/DB::(unprepared|statement)\(\s*[^\'"\s]/', $file->getContents()) === 1) {
            $hits[] = $file->getRelativePathname();
        }
    }

    expect($hits)->toBe([]);
});
