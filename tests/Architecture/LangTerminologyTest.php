<?php

use Tests\Architecture\LangCatalog;

/*
| Terminoloji: aynı kavram için tek ad. Türkçede parola "Parola"dır ("Şifre" kullanılmaz; "şifreleme", "şifre çözme" gibi encryption/cipher anlamıyla serbest);
| "Dashboard" Türkçe arayüzde "Kontrol Paneli"dir. Diğer dillerde yaygın eşanlamlılar yasaktır.
*/

/** Dil => yasak desen listesi (etiket => desen). */
function langForbiddenTerms(): array
{
    return [
        'tr' => [
            'Şifre (parola yerine)' => '/\bşifre(?!l|si çöz|\s*çöz)/iu',
            'Dashboard (Kontrol Paneli yerine)' => '/dashboard/i',
            'Kennwort' => '/kennwort/i',
        ],
        'en' => ['passcode / pass phrase' => '/passcode|pass phrase/i'],
        'de' => ['Kennwort (Passwort yerine)' => '/kennwort/i'],
        'fr' => ['mdp kısaltması' => '/\bmdp\b/i', 'mot-de-passe' => '/mot-de-passe/i'],
        'nl' => ['paswoord (wachtwoord yerine)' => '/paswoord/i'],
    ];
}

it('uses the canonical password term in every language', function (string $locale) {
    $texts = [...LangCatalog::entries($locale), ...LangCatalog::json($locale)];

    foreach (langForbiddenTerms()[$locale] as $label => $pattern) {
        $offenders = array_keys(array_filter($texts, fn (mixed $text): bool => is_string($text) && preg_match($pattern, $text) === 1));

        expect(array_slice($offenders, 0, 8))->toBe([], "{$locale}: yasak terim \"{$label}\"");
    }
})->with(LangCatalog::REQUIRED);

it('translates every English password message with the term Parola (or encryption wording) in Turkish', function () {
    $english = LangCatalog::entries('en');
    $turkish = LangCatalog::entries('tr');
    $checked = 0;
    $offenders = [];

    foreach ($english as $key => $text) {
        if (is_string($text) && preg_match('/password/i', $text) === 1 && is_string($turkish[$key] ?? null)) {
            $checked++;

            if (preg_match('/parola|şifrele/iu', $turkish[$key]) !== 1) {
                $offenders[] = $key;
            }
        }
    }

    expect($checked)->toBeGreaterThan(10)->and($offenders)->toBe([]);
});

it('keeps the Turkish control panel term in the dashboard navigation label and page title', function () {
    $turkish = LangCatalog::entries('tr');

    // Kontrol paneli sayfası hem menü etiketini hem sayfa başlığını `dashboard.title` anahtarından okur.
    expect($turkish['dashboard.title'] ?? null)->toBe('Kontrol Paneli')
        ->and(__('dashboard.title', [], 'tr'))->toBe('Kontrol Paneli');
});

it('leaves no key of the translation catalog identical to its source in a way that suggests it was never translated', function (string $locale) {
    // Uzun (>= 5 sözcük) cümleler kaynak dille bire bir aynıysa çevrilmemiş sayılır; kısa terimler ve markalar aynı kalabilir.
    $source = LangCatalog::entries('tr');
    $untranslated = [];

    foreach (LangCatalog::entries($locale) as $key => $text) {
        if (is_string($text) && isset($source[$key]) && $text === $source[$key] && str_word_count($text, 0, 'çğıöşüÇĞİÖŞÜ') >= 5 && ! str_starts_with($key, 'validation.')) {
            $untranslated[] = $key;
        }
    }

    expect(array_slice($untranslated, 0, 8))->toBe([], "{$locale}: çevrilmemiş görünen anahtarlar");
})->with(['en', 'de', 'fr', 'nl']);
