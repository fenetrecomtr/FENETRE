<?php

use App\Models\Billing\TaxRate;
use App\Models\Cms\Page;
use App\Models\Comms\NotificationRule;
use App\Models\Plan;
use App\Models\Support\SupportQueue;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SystemDataSeeder;

it('seeds the system data a clean production install needs', function () {
    $this->seed(SystemDataSeeder::class);

    expect(Page::query()->count())->toBeGreaterThan(0)
        ->and(TaxRate::query()->where('code', 'tr_kdv_standard')->exists())->toBeTrue()
        ->and(SupportQueue::query()->where('is_default', true)->exists())->toBeTrue()
        ->and(NotificationRule::query()->count())->toBeGreaterThan(0);
});

it('is idempotent: a second run adds nothing', function () {
    $this->seed(SystemDataSeeder::class);
    $counts = [Page::query()->count(), TaxRate::query()->count(), SupportQueue::query()->count()];

    $this->seed(SystemDataSeeder::class);

    expect([Page::query()->count(), TaxRate::query()->count(), SupportQueue::query()->count()])->toBe($counts);
});

it('is part of the default seeder chain and the production first-deploy step', function () {
    config(['provisioning.admin.email' => 'ops@example.test', 'provisioning.admin.password' => 'Abcdef1!ghij']);

    $this->seed(DatabaseSeeder::class);

    expect(TaxRate::query()->where('code', 'tr_kdv_standard')->exists())->toBeTrue()
        ->and(SupportQueue::query()->where('is_default', true)->exists())->toBeTrue()
        ->and(file_get_contents(base_path('deploy/scripts/deploy.sh')))->toContain('SystemDataSeeder');
});

it('seeds sample catalog data only outside production', function () {
    config(['provisioning.admin.email' => 'ops@example.test', 'provisioning.admin.password' => 'Abcdef1!ghij']);

    $this->app->detectEnvironment(fn (): string => 'production');
    $this->seed(DatabaseSeeder::class);
    expect(Plan::query()->count())->toBe(0);

    $this->app->detectEnvironment(fn (): string => 'local');
    $this->seed(DatabaseSeeder::class);
    expect(Plan::query()->count())->toBeGreaterThan(0);
});
