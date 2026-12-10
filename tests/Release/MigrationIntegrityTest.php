<?php

use Illuminate\Support\Str;
use Tests\TestCase;

uses(TestCase::class);

/*
| Migration bütünlüğü (dosya düzeyi): sıfırdan kurulumda bir tablo yalnız zaten oluşmuş tabloya bağlanır.
| Gerçek `migrate:fresh` + geri alma provası `deploy/scripts/release-rehearsal.sh` içindedir.
*/

/** @return array<string, string> dosya adı => içerik, ad sırasıyla (Laravel'in çalıştırma sırası). */
function migrationSources(string $directory = 'database/migrations'): array
{
    $files = glob(base_path($directory).'/*.php') ?: [];
    sort($files);

    return array_combine(array_map('basename', $files), array_map(fn (string $file): string => (string) file_get_contents($file), $files));
}

/**
 * Her tablonun ilk oluşturulduğu dosyanın sırası.
 *
 * @param  array<string, string>  $sources
 * @return array<string, int>
 */
function tableCreationOrder(array $sources): array
{
    $order = [];
    $position = 0;

    foreach ($sources as $source) {
        preg_match_all("/Schema::create\('([a-z_0-9]+)'/", $source, $matches);

        foreach ($matches[1] as $table) {
            $order[$table] ??= $position;
        }

        $position++;
    }

    return $order;
}

/**
 * Dosyanın bağlandığı tablolar: açık `constrained('x')` / `->on('x')` ve sütun adından türeyen örtük bağlar.
 *
 * @return list<string>
 */
function referencedTables(string $source): array
{
    $tables = [];

    preg_match_all("/->(?:constrained|on)\('([a-z_0-9]+)'\)/", $source, $explicit);
    array_push($tables, ...$explicit[1]);

    preg_match_all("/foreignId\('([a-z_0-9]+)_id'\)(?:->[a-zA-Z]+\([^)]*\))*?->constrained\(\)/", $source, $implicit);
    array_push($tables, ...array_map(fn (string $column): string => Str::plural($column), $implicit[1]));

    return array_values(array_unique($tables));
}

it('creates every referenced table before the migration that points to it', function () {
    $sources = migrationSources();
    $created = tableCreationOrder($sources);
    $framework = ['users'];
    $violations = [];
    $position = 0;

    foreach ($sources as $name => $source) {
        foreach (referencedTables($source) as $table) {
            $selfCreated = str_contains($source, "Schema::create('{$table}'");
            $before = isset($created[$table]) && ($created[$table] < $position || $selfCreated);

            if (! $before && ! in_array($table, $framework, true)) {
                $violations[] = "{$name} -> {$table}";
            }
        }

        $position++;
    }

    expect($violations)->toBe([]);
});

it('orders license tables before the support and billing links that reference them', function () {
    $names = array_keys(migrationSources());
    $index = function (string $needle) use ($names): int {
        $position = array_search(true, array_map(fn (string $name): bool => str_contains($name, $needle), $names), true);

        // Bulunamayan ad sessizce 0 sayılmaz: yeniden adlandırılan migration sıralama testini sahte geçirmesin.
        expect($position)->not->toBeFalse("Migration bulunamadı: {$needle}");

        return (int) $position;
    };

    expect($index('create_licenses_table'))->toBeLessThan($index('add_license_to_support_tickets'))
        ->and($index('create_licenses_table'))->toBeLessThan($index('add_billing_links_to_license_tables'))
        ->and($index('create_license_releases_table'))->toBeLessThan($index('add_channel_changelog_and_signature_to_license_releases_table'));
});

it('uses unique migration names and timestamps in the expected format', function () {
    $names = array_keys(migrationSources());
    $classes = array_map(fn (string $name): string => (string) preg_replace('/^\d{4}_\d{2}_\d{2}_\d{6}_/', '', $name), $names);

    expect(array_filter($names, fn (string $name): bool => ! preg_match('/^\d{4}_\d{2}_\d{2}_\d{6}_[a-z0-9_]+\.php$/', $name)))->toBe([])
        ->and(array_unique($classes))->toHaveCount(count($classes));
});

it('defines a down() for every project schema migration so the last batch can be rolled back', function () {
    // Paketlerin yayımladığı şablon migration'ları (ayar, etkinlik günlüğü, medya) kendi down() yazmaz; proje dosyaları yazar.
    $vendorPublished = ['2022_12_14_083707_create_settings_table.php', '2026_12_02_232957_create_activity_log_table.php', '2026_12_02_232957_create_media_table.php'];
    $missing = array_keys(array_filter(migrationSources(), fn (string $source, string $name): bool => ! in_array($name, $vendorPublished, true) && ! str_contains($source, 'function down'), ARRAY_FILTER_USE_BOTH));

    expect($missing)->toBe([]);
});

it('defines a down() for every settings migration so rollback and re-migration are repeatable', function () {
    $missing = array_keys(array_filter(migrationSources('database/settings'), fn (string $source): bool => ! str_contains($source, 'function down')));

    expect($missing)->toBe([]);
});

it('drops foreign keys before the indexes they need when rolling back', function () {
    $source = migrationSources()['2026_12_11_900000_add_license_to_support_tickets.php'];

    expect(strpos($source, 'dropForeign'))->toBeLessThan(strpos($source, 'dropIndex'));
});
