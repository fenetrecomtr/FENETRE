<?php

use Tests\Acceptance\AcceptanceMatrix;
use Tests\TestCase;

uses(TestCase::class);

/*
| Kabul matrisinin bütünlüğü: kayıt dosyasındaki her madde matriste vardır, her maddenin en az bir otomatik
| kabul testi ve var olan kanıt dosyaları bulunur, kısmi/kalan maddeler gerekçelidir.
*/

/** @return array<string, string> Kabul test etiketi => etiketi taşıyan dosya. */
function accTaggedTests(): array
{
    $tags = [];

    foreach (glob(base_path('tests/Acceptance/*Test.php')) ?: [] as $file) {
        preg_match_all("/\bit\('\[([A-Za-z0-9]+)\]/", (string) file_get_contents($file), $matches);

        foreach ($matches[1] as $tag) {
            // Aynı etiketi iki test taşırsa harita birini ezer ve matris yanlış teste bağlanır: etiketler benzersiz olmalıdır.
            expect(array_key_exists($tag, $tags))->toBeFalse("[{$tag}] etiketi birden çok kabul testinde geçiyor: ".($tags[$tag] ?? '').' ve '.basename($file));
            $tags[$tag] = basename($file);
        }
    }

    preg_match_all("/test\('\[([A-Za-z0-9]+)\]/", (string) file_get_contents(base_path('e2e/acceptance/acceptance.spec.js')), $browser);

    foreach ($browser[1] as $tag) {
        $tags[$tag.'@browser'] = 'acceptance.spec.js';
    }

    return $tags;
}

/** Kayıt dosyası ana dizindedir; yoksa kaynak sayımı atlanır. */
function accRegistry(): ?string
{
    $path = dirname(base_path()).'/fenetrecomtr.md';

    return is_file($path) ? (string) file_get_contents($path) : null;
}

it('links every matrix item to existing automated acceptance tests', function () {
    $tags = accTaggedTests();

    foreach (AcceptanceMatrix::all() as $id => $item) {
        expect($item['tags'])->not->toBeEmpty("{$id}: kabul testi yok");

        foreach ($item['tags'] as $tag) {
            expect(array_key_exists($tag, $tags))->toBeTrue("{$id}: [{$tag}] etiketli test yok");
        }

        foreach ($item['evidence'] as $path) {
            expect(file_exists(base_path($path)))->toBeTrue("{$id}: kanıt dosyası yok: {$path}");
        }
    }
});

it('leaves no acceptance test outside the matrix', function () {
    $used = collect(AcceptanceMatrix::all())->pluck('tags')->flatten()->unique()->all();
    $orphans = array_diff(array_map(fn (string $tag) => str_replace('@browser', '', $tag), array_keys(accTaggedTests())), $used);

    expect(array_values($orphans))->toBe([]);
});

it('explains every item that is not a clean pass', function () {
    foreach (AcceptanceMatrix::all() as $id => $item) {
        if ($item['status'] !== AcceptanceMatrix::PASS) {
            expect($item['note'])->not->toBeEmpty("{$id}: gerekçe yok");
        }
    }
});

it('covers every item of the registry file with one matrix row', function () {
    $registry = accRegistry();

    if ($registry === null) {
        $this->markTestSkipped('Kayıt dosyası (ana dizin) bulunamadı.');
    }

    $count = fn (string $prefix): int => collect(AcceptanceMatrix::all())->filter(fn (array $item) => str_starts_with($item['source'], $prefix))->count();

    // Kural tablosu: numaralı satırlar.
    expect(preg_match_all('/^> \| (\d+) \|/m', $registry))->toBe($count('Kural'));

    // §3.1-§3.12 başlıkları.
    expect(preg_match_all('/^### 3\.\d+ /m', $registry))->toBe($count('§3.'));

    // §10 numaralı maddeler.
    $section = substr($registry, (int) strpos($registry, '## 10.'));
    $section = substr($section, 0, (int) strpos($section, 'Dashboard\'da yapılacaklar'));
    expect(preg_match_all('/^\d+\. \*\*/m', $section))->toBe($count('§10.'));

    // §5 açık/karar bekleyen maddeler.
    $open = substr($registry, (int) strpos($registry, '## 5. '));
    $open = substr($open, 0, (int) strpos($open, '## 6. '));
    expect(preg_match_all('/^- \[[ x]\] /m', $open))->toBe($count('§5'));

    // §1.2 maddeleri (8 madde: anahtar üret/düzenle/sil tek satır; imza + genel anahtar tek satır).
    $licensing = substr($registry, (int) strpos($registry, '### 1.2 '));
    $licensing = substr($licensing, 0, (int) strpos($licensing, '### 1.3'));
    expect(preg_match_all('/^- /m', $licensing))->toBe($count('§1.2'));
});
