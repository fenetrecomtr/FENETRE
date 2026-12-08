<?php

use App\Contracts\Dashboard\CustomerMetrics;
use App\Contracts\Dashboard\LicenseMetrics;
use App\Contracts\Dashboard\ModuleRequestMetrics;
use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\ModuleRequestStatus;
use App\Models\Customer;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseModuleRequest;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\DashboardRangePreset;
use App\Support\Dashboard\Direction;
use App\Support\Dashboard\MetricState;
use App\Support\Dashboard\Rows\ActivationSummary;
use App\Support\Dashboard\Sources\EloquentCustomerMetrics;
use App\Support\Dashboard\Sources\EloquentLicenseMetrics;
use App\Support\Dashboard\Sources\EloquentModuleRequestMetrics;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function dashCustomer(string $name = 'Acme', ?string $createdAt = null): Customer
{
    $customer = Customer::query()->create(['type' => 'organization', 'name' => $name, 'locale' => 'tr']);

    if ($createdAt !== null) {
        DB::table('customers')->where('id', $customer->id)->update(['created_at' => $createdAt]);
    }

    return $customer;
}

it('binds the eloquent sources instead of the null fallbacks', function () {
    expect(app(CustomerMetrics::class))->toBeInstanceOf(EloquentCustomerMetrics::class)
        ->and(app(LicenseMetrics::class))->toBeInstanceOf(EloquentLicenseMetrics::class)
        ->and(app(ModuleRequestMetrics::class))->toBeInstanceOf(EloquentModuleRequestMetrics::class);
});

it('reports a real zero and an empty list for customers on an empty database', function () {
    $metrics = app(CustomerMetrics::class);

    expect($metrics->total()->state)->toBe(MetricState::Value)
        ->and($metrics->total()->value)->toBe(0)
        ->and($metrics->recent(5)->isEmpty())->toBeTrue()
        ->and($metrics->newInRange(DashboardFilter::forPreset(DashboardRangePreset::Last30Days))->value)->toBe(0);
});

it('counts customers, new customers with a trend, and lists the latest without internal ids', function () {
    dashCustomer('Old', now()->subDays(40)->toDateTimeString());
    dashCustomer('Older', now()->subDays(45)->toDateTimeString());
    dashCustomer('Recent A');
    dashCustomer('Recent B');
    dashCustomer('Recent C');

    $metrics = app(CustomerMetrics::class);
    $filter = DashboardFilter::forPreset(DashboardRangePreset::Last30Days);

    $new = $metrics->newInRange($filter);
    $recent = $metrics->recent(2);

    expect($metrics->total()->value)->toBe(5)
        ->and($new->value)->toBe(3)
        ->and($new->trend->direction)->toBe(Direction::Up)
        ->and($new->trend->previous)->toBe('2')
        ->and($recent->value)->toHaveCount(2)
        ->and(strlen($recent->value[0]->publicId))->toBe(26);
});

it('recomputes after the customers epoch changes and keeps unrelated domains cached', function () {
    $metrics = app(CustomerMetrics::class);
    expect($metrics->total()->value)->toBe(0);

    DB::table('customers')->insert(['public_id' => (string) Str::ulid(), 'type' => 'organization', 'name' => 'Raw', 'locale' => 'tr', 'created_at' => now(), 'updated_at' => now()]);
    expect($metrics->total()->value)->toBe(0); // önbellekten

    dashCustomer('Via Eloquent'); // saved olayı çağı artırır
    expect($metrics->total()->value)->toBe(2);
});

it('computes the license distribution, expired split, activations and expiring list', function () {
    License::factory()->create(['expires_at' => null]);
    License::factory()->create(['expires_at' => now()->addDays(10)]);
    License::factory()->create(['expires_at' => now()->subDay()]);
    License::factory()->suspended()->create();

    $license = License::factory()->create(['expires_at' => now()->addDays(3)]);
    LicenseActivation::factory()->create(['license_id' => $license->id, 'domain' => 'a.example.test']);
    LicenseActivation::factory()->create(['license_id' => $license->id, 'domain' => 'b.example.test', 'status' => ActivationStatus::Released]);

    $metrics = app(LicenseMetrics::class);

    expect($metrics->activeCount()->value)->toBe(3)
        ->and($metrics->byStatus()->value)->toMatchArray(['active' => 3, 'suspended' => 1, 'revoked' => 0, 'expired' => 1])
        ->and($metrics->activations()->value)->toEqual(new ActivationSummary(1, 1, 2));

    $expiring = $metrics->expiringWithin(30, 8)->value;

    expect($expiring)->toHaveCount(2)
        ->and($expiring[0]->daysLeft)->toBe(3)
        ->and($expiring[1]->daysLeft)->toBe(10);
});

it('never exposes the raw key or its hash through license rows', function () {
    $license = License::factory()->create(['expires_at' => now()->addDays(5)]);

    $row = app(LicenseMetrics::class)->expiringWithin(30, 5)->value[0];
    $dump = json_encode((array) $row, JSON_THROW_ON_ERROR);

    expect($row->keyHint)->toBe($license->key_hint)
        ->and($dump)->not->toContain($license->key)
        ->and($dump)->not->toContain($license->key_hash);
});

it('lists pending module requests ordered by request count', function () {
    $low = LicenseModuleRequest::factory()->create(['request_count' => 1]);
    $high = LicenseModuleRequest::factory()->create(['request_count' => 7, 'status' => ModuleRequestStatus::InProgress]);
    LicenseModuleRequest::factory()->create(['status' => ModuleRequestStatus::Granted]);

    $metrics = app(ModuleRequestMetrics::class);
    $rows = $metrics->open(8)->value;

    expect($metrics->openCount()->value)->toBe(2)
        ->and($rows)->toHaveCount(2)
        ->and($rows[0]->publicId)->toBe($high->public_id)
        ->and($rows[1]->publicId)->toBe($low->public_id);
});

it('returns empty states, not unavailable, when no module request or license is pending', function () {
    expect(app(ModuleRequestMetrics::class)->open(8)->isEmpty())->toBeTrue()
        ->and(app(LicenseMetrics::class)->expiringWithin(30, 8)->isEmpty())->toBeTrue()
        ->and(app(LicenseMetrics::class)->activeCount()->value)->toBe(0);
});
