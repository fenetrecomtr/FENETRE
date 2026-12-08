<?php

/*
|--------------------------------------------------------------------------
| Desteklenen arayüz dilleri
|--------------------------------------------------------------------------
| Tek kaynak: yeni dil eklemek için `php artisan lang:add {kod} --name=...`
| komutu lang/{kod} iskeletini oluşturur ve buraya (supported + regions) satır ekler. URL'lerde dil öneki kullanılmaz; dil
| kullanıcı bazlı (users.locale) tutulur.
*/

return [

    // Varsayılan dil (kurulumda .env üzerinden belirlenir).
    'default' => env('APP_LOCALE', 'tr'),

    // Kaynak dil: tüm çeviri dosyalarının referansı; lang:check ve çeviri yönetimi bu dile göre karşılaştırır.
    'source' => 'tr',

    // Çevirisi eksik anahtarlar için yedek dil. Zincir: kullanıcı dili -> yedek dil (varsayılan: kaynak dil).
    'fallback' => env('LOCALE_FALLBACK', 'tr'),

    // Dil kodu => kendi dilindeki ad.
    'supported' => [
        'tr' => 'Türkçe',
        'en' => 'English',
        'de' => 'Deutsch',
        'fr' => 'Français',
        'nl' => 'Nederlands',
    ],

    // Panelden düzenlenemeyen (salt-okunur) çeviri grupları: kimlik doğrulama ve doğrulama iletileri
    // kimlik avı amaçlı değiştirilemesin diye yalnızca dil dosyalarından gelir.
    'readonly_groups' => ['auth', 'passwords', 'validation'],

    // Dil kodu => ISO 3166-1 bölge kodu: Open Graph yerel ayarını (og:locale, örn. en_US) üretir.
    'regions' => [
        'tr' => 'TR',
        'en' => 'US',
        'de' => 'DE',
        'fr' => 'FR',
        'nl' => 'NL',
    ],

    // Dil kodu => PHP tarih biçimi (tarih seçici ve tablo gösterimi); tanımsız dil ISO biçimine (Y-m-d) düşer.
    'date_formats' => [
        'tr' => 'd.m.Y',
        'en' => 'm/d/Y',
        'de' => 'd.m.Y',
        'fr' => 'd/m/Y',
        'nl' => 'd-m-Y',
    ],

];
