<?php

use App\Auth\Permission;
use App\Enums\Currency;
use App\Models\Dashboard\DashboardPreference;
use App\Models\User;
use App\Services\Dashboard\DashboardLayoutResolver;
use App\Services\Dashboard\DashboardPreferenceRepository;
use App\Services\Dashboard\DashboardWidgetRegistry;
use App\Services\Dashboard\WidgetDefinition;
use App\Support\Dashboard\DashboardRangePreset;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

afterEach(fn () => DashboardWidgetRegistry::flush());

/** @return list<string> */
function dashPlacementKeys(User $user, bool $includeHidden = false): array
{
    return array_map(fn ($placement) => $placement->key, app(DashboardLayoutResolver::class)->resolve($user, $includeHidden));
}

it('lists only registered widgets whose class exists, ordered by default order', function () {
    $keys = array_keys(DashboardWidgetRegistry::all());

    expect($keys)->toContain('customer_stats', 'monitoring_summary', 'support_queue', 'recent_activity')
        ->and($keys)->toContain('upcoming_renewals', 'revenue_trend', 'security_alerts')
        ->and($keys)->toBe(array_values(array_unique($keys)));
});

it('lets other areas register their own widgets and skips entries without a class', function () {
    DashboardWidgetRegistry::extend(fn () => [
        new WidgetDefinition('custom_one', [stdClass::class], [Permission::CustomersView], 5),
        new WidgetDefinition('ghost', ['App\Filament\Widgets\DoesNotExist'], [], 6),
    ]);

    expect(DashboardWidgetRegistry::all())->toHaveKey('custom_one')->not->toHaveKey('ghost')
        ->and(array_key_first(DashboardWidgetRegistry::all()))->toBe('custom_one');
});

it('never places a widget the user has no permission for', function () {
    $owner = User::factory()->owner()->create();
    $viewer = User::factory()->create(); // Salt Okunur
    $support = User::factory()->support()->create();

    expect(dashPlacementKeys($owner))->toContain('customer_stats', 'monitoring_summary', 'recent_activity')
        ->and(dashPlacementKeys($support))->toContain('support_queue')
        ->and(dashPlacementKeys($support))->not->toContain('recent_activity', 'revenue_trend')
        ->and(dashPlacementKeys($viewer))->not->toContain('security_alerts');
});

it('applies stored order, hidden widgets and spans, appends unmentioned widgets and drops stale keys', function () {
    $owner = User::factory()->owner()->create();
    DashboardPreference::factory()->create(['user_id' => $owner->id, 'layout' => [
        'order' => ['recent_activity', 'removed_widget', 'customer_stats'],
        'hidden' => ['monitoring_summary'],
        'spans' => ['customer_stats' => 6, 'recent_activity' => 7], // 7 izinli değil
    ]]);

    $placements = app(DashboardLayoutResolver::class)->resolve($owner);
    $byKey = collect($placements)->keyBy('key');
    $keys = array_keys($byKey->all());

    expect(array_slice($keys, 0, 2))->toBe(['recent_activity', 'customer_stats'])
        ->and($keys)->not->toContain('monitoring_summary', 'removed_widget')
        ->and($byKey['customer_stats']->span)->toBe(6)
        ->and($byKey['recent_activity']->span)->toBe(12) // varsayılana döner
        ->and(dashPlacementKeys($owner, includeHidden: true))->toContain('monitoring_summary');
});

it('saves a valid layout with the customize permission and bumps the version', function () {
    $admin = User::factory()->admin()->create();
    $repository = app(DashboardPreferenceRepository::class);

    $first = $repository->saveLayout($admin, ['recent_activity', 'customer_stats'], ['monitoring_summary'], ['customer_stats' => 8]);
    $second = $repository->saveLayout($admin, ['customer_stats'], [], [], expectedVersion: $first->version);

    expect($first->version)->toBe(1)
        ->and($second->version)->toBe(2)
        ->and($second->layout['order'])->toBe(['customer_stats'])
        ->and(DashboardPreference::query()->where('user_id', $admin->id)->count())->toBe(1);
});

it('rejects a stale version when the layout was changed in another tab', function () {
    $admin = User::factory()->admin()->create();
    $repository = app(DashboardPreferenceRepository::class);
    $repository->saveLayout($admin, ['customer_stats'], [], []);

    $repository->saveLayout($admin, ['customer_stats'], [], [], expectedVersion: 0);
})->throws(ValidationException::class);

it('rejects unknown keys, class names, unpermitted widgets, invalid spans and hiding a non-hideable widget', function (array $order, array $hidden, array $spans) {
    $support = User::factory()->support()->create(); // dashboard.customize var, recent_activity yok

    app(DashboardPreferenceRepository::class)->saveLayout($support, $order, $hidden, $spans);
})->with([
    'unknown key' => [['nope'], [], []],
    'class name' => [['App\Filament\Widgets\DashboardStats'], [], []],
    'not permitted' => [['recent_activity'], [], []],
    'not permitted hidden' => [[], ['recent_activity'], []],
    'invalid span' => [['customer_stats'], [], ['customer_stats' => 5]],
    'string span' => [['customer_stats'], [], ['customer_stats' => '8']],
    'span unknown key' => [[], [], ['nope' => 8]],
])->throws(ValidationException::class);

it('refuses to hide a widget that is not hideable', function () {
    $owner = User::factory()->owner()->create();

    app(DashboardPreferenceRepository::class)->saveLayout($owner, [], ['security_alerts'], []);
})->skip(fn () => ! array_key_exists('security_alerts', DashboardWidgetRegistry::all()), 'SecurityAlerts bileşeni henüz yazılmadı (dalga 4).')->throws(ValidationException::class);

it('refuses an inactive account that no longer holds the customize permission', function () {
    $inactive = User::factory()->admin()->create(['is_active' => false]);

    app(DashboardPreferenceRepository::class)->saveLayout($inactive, ['customer_stats'], [], []);
})->throws(AuthorizationException::class);

it('only ever touches the given user preference', function () {
    $alice = User::factory()->admin()->create();
    $bob = User::factory()->admin()->create();
    $repository = app(DashboardPreferenceRepository::class);

    $repository->saveLayout($alice, ['customer_stats'], [], []);

    expect($repository->forUser($bob))->toBeNull()
        ->and($repository->forUser($alice)->user_id)->toBe($alice->id);

    $repository->resetLayout($alice);

    expect($repository->forUser($alice)->layout)->toBe([])
        ->and($repository->forUser($alice)->version)->toBe(2);
});

it('remembers range and currency, restores them as the default filter and never stores a custom range', function () {
    $user = User::factory()->owner()->create();
    $repository = app(DashboardPreferenceRepository::class);

    expect($repository->defaultFilter($user)->preset)->toBe(DashboardRangePreset::Last30Days);

    $repository->rememberFilters($user, DashboardRangePreset::Last90Days, Currency::EUR);
    $filter = $repository->defaultFilter($user);

    expect($filter->preset)->toBe(DashboardRangePreset::Last90Days)
        ->and($filter->currency)->toBe(Currency::EUR);

    $repository->rememberFilters($user, DashboardRangePreset::Custom, null);

    expect($repository->defaultFilter($user)->preset)->toBe(DashboardRangePreset::Last90Days)
        ->and($repository->forUser($user)->default_currency)->toBeNull();
});

it('deletes preferences together with the user', function () {
    $user = User::factory()->create();
    DashboardPreference::factory()->create(['user_id' => $user->id]);

    $user->forceDelete();

    expect(DashboardPreference::query()->count())->toBe(0);
});
