<?php

use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\LicenseStatus;
use App\Models\License;
use App\Models\LicenseCheckLog;
use App\Models\LicenseModule;
use App\Models\User;
use App\Services\Licensing\ActivationService;
use App\Services\Licensing\RequestContext;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;

it('reads the existing activations with a locking read so concurrent binds cannot exceed the slot limit', function () {
    $license = License::factory()->create(['max_activations' => 1]);
    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        $queries[] = strtolower($query->sql);
    });

    app(ActivationService::class)->bind($license, 'a.example.test', new RequestContext('req', '203.0.113.5'));

    // Lisansın bağlarını okuyan sorgu (alan adı koşulu olmayan, yalnız lisansa göre süzen) kilitli olmalıdır.
    $bindingsRead = collect($queries)->first(fn (string $sql): bool => str_contains($sql, 'from `license_activations`')
        && str_contains($sql, '`license_id` = ?')
        && ! str_contains($sql, '`domain`'));

    // Düz okuma, işlemin anlık görüntüsünü kullanır ve sıra bekleyen eşzamanlı bağlamayı görmez.
    expect($bindingsRead)->not->toBeNull()
        ->and(trim($bindingsRead))->toEndWith('for update');
});

it('still refuses a second domain once the slot is taken and re-binds a released domain', function () {
    $license = License::factory()->create(['max_activations' => 1]);
    $service = app(ActivationService::class);
    $context = new RequestContext('req', '203.0.113.5');

    $first = $service->bind($license, 'a.example.test', $context);

    expect($first)->not->toBeNull()
        ->and($service->bind($license, 'b.example.test', $context))->toBeNull();

    $first->forceFill(['status' => ActivationStatus::Released])->save();

    expect($service->bind($license, 'b.example.test', $context))->not->toBeNull()
        ->and($license->activations()->where('status', ActivationStatus::Active)->count())->toBe(1);
});

it('never lets a revoked license change status at the model level', function () {
    $license = License::factory()->create(['status' => LicenseStatus::Revoked]);

    expect(fn () => $license->update(['status' => LicenseStatus::Active]))->toThrow(LogicException::class);
    expect($license->refresh()->status)->toBe(LicenseStatus::Revoked);
});

it('denies module exceptions of a revoked license even to a role with the update permission', function () {
    $admin = User::factory()->admin()->create();
    $revoked = LicenseModule::factory()->create(['license_id' => License::factory()->create(['status' => LicenseStatus::Revoked])->getKey()]);
    $active = LicenseModule::factory()->create();

    expect($admin->can('update', $revoked))->toBeFalse()
        ->and($admin->can('delete', $revoked))->toBeFalse()
        ->and($admin->can('update', $active))->toBeTrue()
        ->and($admin->can('delete', $active))->toBeTrue();
});

it('schedules the nightly pruning of the call log', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event): bool => str_contains((string) $event->command, 'model:prune') && str_contains((string) $event->command, class_basename(LicenseCheckLog::class)));

    expect($events)->toHaveCount(1);
});
