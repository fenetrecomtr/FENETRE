<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/*
| Toplu atama: istemciden gelen bir diziyle `fill()`/`create()` çağrıldığında ayrıcalıklı sütunlar yazılamamalı.
| Tüm Eloquent modelleri yansıma ile bulunur; yeni bir model eklendiğinde otomatik kapsanır.
*/

/**
 * Hiçbir modelin `$fillable` listesinde bulunmaması gereken kimlik/sır sütunları. `role`, `is_active`, `*_by` gibi yönetici
 * formlarıyla yazılan alanlar burada değildir: onlar politika (`UserPolicy`, `UserProtection`) ile korunur ve ayrı sınanır.
 */
const GUARDED_COLUMNS = [
    'id', 'public_id', 'remember_token', 'key_hash', 'token_hash', 'locked_until', 'failed_login_count',
    'email_verified_at', 'two_factor_secret', 'two_factor_recovery_codes',
];

/** Ziyaretçi/müşteri girdisiyle doğrudan doldurulan, bu yüzden hiçbir ayrıcalıklı alanı olmaması gereken modeller. */
const PUBLIC_INPUT_MODELS = [
    'App\Models\Support\Ticket', 'App\Models\Support\SupportMessage', 'App\Models\Support\AccessToken',
    'App\Models\Support\CsatResponse', 'App\Models\Billing\Order', 'App\Models\Billing\Payment',
];

/** Kasıtlı olarak `$guarded = []` kullanan, yalnızca sunucu kodunun yazdığı kayıt tabloları (HTTP girdisiyle doldurulmaz). */
const SERVER_WRITTEN_MODELS = [
    'App\Models\Api\ApiRequestLog',
    'App\Models\Api\WebhookDelivery',
    'App\Models\Ops\HealthCheckResult',
    'App\Models\Ops\BackupRun',
    // Ara (pivot) modeller: yalnız yönetici formu ilişki kurar.
    'App\Models\Cms\FeatureRowPlan',
    'App\Models\Support\SupportQueueMember',
];

/** @return list<class-string<Model>> */
function allModelClasses(): array
{
    $classes = [];

    foreach ((new Finder)->files()->in(app_path('Models'))->name('*.php') as $file) {
        $class = 'App\\Models\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

        if (class_exists($class) && is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()) {
            $classes[] = $class;
        }
    }

    return $classes;
}

it('keeps privileged columns out of every model\'s fillable list', function () {
    $violations = [];

    foreach (allModelClasses() as $class) {
        $leaked = array_intersect((new $class)->getFillable(), GUARDED_COLUMNS);

        // Çağrı günlüğü, denenen anahtarın özetini sunucu tarafında yazar; istek gövdesinden doldurulmaz.
        if ($class === 'App\\Models\\LicenseCheckLog') {
            $leaked = array_diff($leaked, ['key_hash']);
        }

        if ($leaked !== []) {
            $violations[$class] = array_values($leaked);
        }
    }

    expect($violations)->toBe([]);
});

it('permits an open (non-wildcard) guarded list only on server-written models', function () {
    $open = [];

    foreach (allModelClasses() as $class) {
        $model = new $class;

        // `$guarded = ['id']` gibi kısmi listeler de neredeyse tamamen açıktır: yalnız `['*']` (varsayılan) kapalı sayılır.
        if ($model->getFillable() === [] && ! in_array('*', $model->getGuarded(), true)) {
            $open[] = $class;
        }
    }

    expect(array_values(array_diff($open, SERVER_WRITTEN_MODELS)))->toBe([]);
});

it('locks every field of the models that visitors and customers fill', function () {
    foreach (PUBLIC_INPUT_MODELS as $class) {
        expect((new $class)->getFillable())->toBe([], "{$class} accepts mass assignment");
    }
});

it('ignores the identifier and secret keys passed through fill() on the user model', function () {
    $user = new User;
    $user->fill(['name' => 'Eve', 'email' => 'eve@example.test', 'public_id' => 'X', 'remember_token' => 'T', 'email_verified_at' => now(), 'locked_until' => now()]);

    expect($user->getAttributes())->not->toHaveKey('public_id')->not->toHaveKey('remember_token')->not->toHaveKey('email_verified_at')->not->toHaveKey('locked_until');
});

it('does not expose hashes, secrets or tokens when models are serialized', function () {
    $hidden = [];

    foreach (allModelClasses() as $class) {
        $model = new $class;
        $sensitive = array_filter(
            array_merge($model->getFillable(), array_keys($model->getCasts())),
            fn (string $column): bool => (bool) preg_match('/(^|_)(password|secret|private_key|two_factor|passphrase)(_|$)/', $column) && ! str_ends_with($column, '_at'),
        );

        foreach ($sensitive as $column) {
            if (! in_array($column, $model->getHidden(), true)) {
                $hidden[$class][] = $column;
            }
        }
    }

    expect($hidden)->toBe([]);
});
