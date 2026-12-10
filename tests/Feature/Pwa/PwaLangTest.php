<?php

/** Dizi anahtarlarını düzleştirir: "a.b.c" biçiminde yaprak anahtarlar. */
function pwaLangKeys(array $array, string $prefix = ''): array
{
    $keys = [];

    foreach ($array as $key => $value) {
        is_array($value) && ! array_is_list($value)
            ? $keys = [...$keys, ...pwaLangKeys($value, $prefix.$key.'.')]
            : $keys[] = $prefix.$key;
    }

    return $keys;
}

it('has the same keys and no empty values in every language', function () {
    $source = pwaLangKeys(require lang_path('tr/pwa.php'));
    sort($source);

    foreach (array_keys(config('locales.supported')) as $locale) {
        $translations = require lang_path($locale.'/pwa.php');
        $keys = pwaLangKeys($translations);
        sort($keys);

        expect($keys)->toBe($source);

        array_walk_recursive($translations, fn ($value) => expect(trim((string) $value))->not->toBe(''));
    }
});

it('keeps list lengths identical across languages', function () {
    // Referans dil (tr) listelerinin uzunluğu: diğer diller aynı sayıda adım içermeli.
    $reference = require lang_path(config('locales.default').'/pwa.php');

    foreach (array_keys(config('locales.supported')) as $locale) {
        $translations = require lang_path($locale.'/pwa.php');

        expect($translations['client']['install_ios_steps'])->toHaveCount(count($reference['client']['install_ios_steps']))
            ->and($translations['client']['install_mac_steps'])->toHaveCount(count($reference['client']['install_mac_steps']));
    }
});
