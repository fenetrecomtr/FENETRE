<?php

/*
|--------------------------------------------------------------------------
| Test başlatıcısı: testler yalnızca ayrı test veritabanında çalışır
|--------------------------------------------------------------------------
| Test veritabanı adı `.env` içindeki `DB_TEST_DATABASE` anahtarından gelir (koda yazılmaz). Komut satırından
| `DB_DATABASE=<ad>` verilirse o geçerlidir (paralel test veritabanları için). Hiçbiri yoksa testler dev
| veritabanına dokunmasın diye çalıştırılmaz. Seçilen ad her durumda `TestSafety` kuralından geçmek zorundadır.
| Paralel koşuda ana süreç uygulamayı bu dosyadan önce açıp `.env` değerlerini ortama yazar; ortamdaki ad `.env`
| içindeki asıl veritabanıysa test hedefi olamayacağından "verilmemiş" sayılır ve test veritabanına geçilir.
|
| Testler gerçek `storage/` dizinine de yazmaz: `LARAVEL_STORAGE_PATH` ayrı bir deneme köküne çevrilir (disk kökleri,
| günlükler, derlenen görünümler ve `storage_path()` ile yazan her sınıf dahil; tek tek disk sahtelemeye güvenilmez).
*/

use Tests\Support\TestSafety;
use Tests\Support\TestStorage;

require __DIR__.'/../vendor/autoload.php';

TestStorage::redirect(dirname(__DIR__));

$values = Dotenv\Dotenv::createArrayBacked(dirname(__DIR__))->safeLoad();

$database = getenv('DB_DATABASE');

if ($database === false || $database === ($values['DB_DATABASE'] ?? null)) {
    $database = $values['DB_TEST_DATABASE'] ?? '';

    if ($database === '') {
        fwrite(STDERR, "Test veritabanı belirtilmedi: .env içine DB_TEST_DATABASE ekleyin veya DB_DATABASE verin.\n");
        exit(1);
    }

    putenv("DB_DATABASE={$database}");
    $_ENV['DB_DATABASE'] = $_SERVER['DB_DATABASE'] = $database;
}

try {
    TestSafety::assertTestDatabase($database, $values['DB_DATABASE'] ?? null);
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage()."\n");
    exit(1);
}
