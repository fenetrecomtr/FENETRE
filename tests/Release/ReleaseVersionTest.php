<?php

use Tests\Support\ProjectFiles;
use Tests\TestCase;

uses(TestCase::class);

/*
| Sürüm kaydı: `VERSION` tek kaynaktır; değişiklik günlüğünün en üst girdisi aynı sürümü ve tarihini taşır,
| girdiler yeniden eskiye sıralıdır. Günlük yönetim dosyasıdır: proje dışında, ana dizinde `CHANGELOG-site.md`
| olarak durur (klasör kuralı) ve dağıtım paketine girmez.
*/

/** Değişiklik günlüğünün içeriği; dosya proje dışında olduğundan paket içinden çalışan koşularda boş döner. */
function changelogSource(): ?string
{
    $path = base_path('../CHANGELOG-site.md');

    return is_file($path) ? (string) file_get_contents($path) : null;
}

/** @return list<array{version: string, date: string}> Günlükteki sürüm başlıkları (yukarıdan aşağıya). */
function changelogEntries(): array
{
    preg_match_all('/^## \[(\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?)\] - (\d{4}-\d{2}-\d{2})$/m', changelogSource() ?? '', $matches, PREG_SET_ORDER);

    return array_map(fn (array $match): array => ['version' => $match[1], 'date' => $match[2]], $matches);
}

it('records the current VERSION as the newest changelog entry', function () {
    $entries = changelogEntries();

    if (changelogSource() === null) {
        $this->markTestSkipped('Değişiklik günlüğü ana dizinde bulunamadı.');
    }

    expect($entries)->not->toBeEmpty()
        ->and($entries[0]['version'])->toBe(trim(ProjectFiles::read('VERSION')))
        ->and(config('version.current'))->toBe($entries[0]['version']);
});

it('lists changelog entries from newest to oldest with valid dates', function () {
    $entries = changelogEntries();
    $versions = array_column($entries, 'version');
    $sorted = $versions;
    usort($sorted, 'version_compare');

    expect($versions)->toBe(array_reverse($sorted))
        ->and(array_unique($versions))->toHaveCount(count($versions));

    foreach ($entries as $entry) {
        expect(checkdate((int) substr($entry['date'], 5, 2), (int) substr($entry['date'], 8, 2), (int) substr($entry['date'], 0, 4)))->toBeTrue();
    }
});

it('keeps the changelog out of the distribution package and free of emoji and secrets', function () {
    $changelog = changelogSource() ?? '';

    expect(config('ops.hygiene.export_ignore'))->toContain('CHANGELOG.md')
        ->and(preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $changelog))->toBe(0)
        ->and(preg_match('/(password|secret|token)\s*[:=]\s*\S{8,}/i', $changelog))->toBe(0);
});
