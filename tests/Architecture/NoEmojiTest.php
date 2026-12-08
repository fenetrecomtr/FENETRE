<?php

use Tests\Support\ProjectFiles;

/*
| Emoji ikon yasağı (kural 10): arayüzde tek ikon seti Heroicons'tur. Kaynak, görünüm, dil ve betik dosyalarında
| emoji ve emoji gibi çizilen simge karakterleri bulunamaz.
*/

/** Emoji ve simge blokları: pictograph/emoji planları, çeşitli simgeler, dingbat'ler, yıldız/ok simgeleri, çeşitleme seçici. */
const ARCH_EMOJI_PATTERN = '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{25A0}-\x{25FF}\x{FE0F}\x{200D}\x{20E3}]/u';

it('contains no emoji or pictographic symbol in application files', function () {
    $files = [
        ...ProjectFiles::sources(['php', 'js', 'css', 'json', 'svg']),
        ...ProjectFiles::in(['resources', 'public/js', 'public/css'], ['php', 'html', 'svg']),
        ...ProjectFiles::in(['tests'], ['php']),
        'README.md', 'composer.json', 'package.json', '.env.example',
    ];

    foreach (array_unique($files) as $file) {
        // Bu dosya deseni tanımlamak için bloklara atıf yapar; kendi içeriği taranmaz.
        if ($file === 'tests/Architecture/NoEmojiTest.php') {
            continue;
        }

        preg_match(ARCH_EMOJI_PATTERN, ProjectFiles::read($file), $match);

        expect($match)->toBe([], 'Emoji/simge karakteri bulundu: '.$file.' ('.($match[0] ?? '').')');
    }
});
