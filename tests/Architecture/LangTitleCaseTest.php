<?php

use Tests\Architecture\LangCatalog;
use Tests\Support\ProjectFiles;

/*
| Arayüz metin biçimi: menü öğeleri, sayfa başlıkları, düğmeler, tablo ve filtre başlıkları her sözcük büyük harfle yazılır
| (`Fatura Oluştur`, `İş Emirleri`). Türkçede bağlaçlar/edatlar, İngilizcede kısa edatlar/bağlaçlar küçük kalabilir. Cümleler
| (hata, bildirim, açıklama) bu kuralın dışındadır. Etiketler kaynak koddan çıkarılır: Action/Column/Filter/Tab `->label(__(...))`,
| navigasyon etiketleri/grupları, sayfa `$title` değerleri ve `navigation` grubunun tamamı.
*/

/** Küçük kalmasına izin verilen sözcükler (dil => sözcük listesi); ilk sözcük her zaman büyüktür. */
function titleCaseMinorWords(): array
{
    return [
        'tr' => ['ve', 'ile', 'için', 'de', 'da', 'mi', 'mı', 'mu', 'mü', 'veya', 'ya'],
        'en' => ['a', 'an', 'and', 'or', 'of', 'for', 'to', 'the', 'in', 'on', 'by', 'with', 'at', 'per', 'vs', 'as', 'from'],
    ];
}

/**
 * Arayüz başlığı olan çeviri anahtarları (kaynak koddan).
 *
 * @return list<string>
 */
function uiTitleKeys(): array
{
    $call = '(?:->\w+\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\))';
    $keys = [];

    foreach (ProjectFiles::in(['app/Filament'], ['php']) as $file) {
        $source = ProjectFiles::read($file);

        preg_match_all("/\\w*(?:Action|Column|Filter|Tab)::make\\((?:[^()]|\\([^()]*\\))*\\){$call}*?->label\\(__\\('([\\w.]+)'\\)\\)/", $source, $labels);
        preg_match_all("/(?:navigationLabel|NavigationLabel|navigationGroup|\\\$title)\\b[^;]*?__\\('([\\w.]+)'\\)/", $source, $titles);

        array_push($keys, ...$labels[1], ...$titles[1]);
    }

    foreach (array_keys(LangCatalog::entries('tr')) as $key) {
        if (str_starts_with($key, 'navigation.')) {
            $keys[] = $key;
        }
    }

    return array_values(array_unique($keys));
}

/** Başlıkta küçük harfle başlayan (kurala aykırı) sözcükler. */
function lowercaseTitleWords(string $title, array $minor): array
{
    $bad = [];

    foreach (preg_split('/[\s\/]+/u', trim($title)) ?: [] as $index => $word) {
        // Harfle başlamayan simgeler/sayılar ve küçük bağlaçlar (ilk sözcük hariç) kural dışıdır.
        if (preg_match('/^\p{L}/u', $word) !== 1 || ($index > 0 && in_array(mb_strtolower($word), $minor, true))) {
            continue;
        }

        if (mb_strtoupper(mb_substr($word, 0, 1)) !== mb_substr($word, 0, 1)) {
            $bad[] = $word;
        }
    }

    return $bad;
}

it('finds a meaningful number of UI title keys in the source', function () {
    expect(count(uiTitleKeys()))->toBeGreaterThan(150);
});

it('writes menu, page, button, column and filter titles in Title Case', function (string $locale) {
    $entries = LangCatalog::entries($locale);
    $offenders = [];

    foreach (uiTitleKeys() as $key) {
        if (is_string($entries[$key] ?? null) && lowercaseTitleWords($entries[$key], titleCaseMinorWords()[$locale]) !== []) {
            $offenders[] = $key.' => '.$entries[$key];
        }
    }

    expect(array_slice($offenders, 0, 10))->toBe([], "{$locale}: Title Case kuralına aykırı başlıklar");
})->with(['tr', 'en']);

it('detects a lowercase word in a title (rule self-check)', function () {
    expect(lowercaseTitleWords('Fatura oluştur', ['ve']))->toBe(['oluştur'])
        ->and(lowercaseTitleWords('Servis ve Saha', ['ve']))->toBe([])
        ->and(lowercaseTitleWords('İş Emirleri', ['ve']))->toBe([]);
});
