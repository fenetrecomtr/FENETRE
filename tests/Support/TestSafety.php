<?php

namespace Tests\Support;

use RuntimeException;

/**
 * Test güvenliği: testler yalnızca ayrılmış test veritabanında çalışır.
 *
 * `RefreshDatabase` her çalışmada tabloları siler; yanlışlıkla geliştirme veya canlı veritabanına bağlanırsa
 * veri kaybı olur. Bu sınıf veritabanı adını kural olarak doğrular: ad `_testing` ile biter ya da paralel
 * çalışma için `_testing_<ek>` biçimindedir; paralel test işçileri Laravel'in ürettiği `_test_<n>` son ekini de taşıyabilir ve `.env` içindeki asıl (geliştirme) veritabanıyla aynı olamaz.
 */
final class TestSafety
{
    /** Kabul edilen test veritabanı adı kalıbı: `..._testing`, `..._testing_<ek>` veya paralel işçi son ekli (`..._test_<n>`) ad. */
    private const NAME_PATTERN = '/_testing(_[a-z0-9]+)?(_test_[0-9]+)?$/';

    /** Ad kurala uyuyor mu? */
    public static function isTestDatabase(string $database): bool
    {
        return preg_match(self::NAME_PATTERN, $database) === 1;
    }

    /**
     * Ad test veritabanı kuralına uymuyorsa ya da asıl veritabanıyla aynıysa istisna fırlatır.
     *
     * @param  string|null  $primaryDatabase  `.env` içindeki asıl (geliştirme) veritabanı adı
     */
    public static function assertTestDatabase(string $database, ?string $primaryDatabase = null): void
    {
        if (! self::isTestDatabase($database)) {
            throw new RuntimeException("Güvensiz test veritabanı: \"{$database}\". Ad `_testing` veya `_testing_<ek>` ile bitmelidir.");
        }

        if ($primaryDatabase !== null && $primaryDatabase !== '' && $database === $primaryDatabase) {
            throw new RuntimeException('Test veritabanı asıl veritabanıyla aynı olamaz.');
        }
    }

    /** Yan veritabanı (ör. geri yükleme doğrulaması) test ailesinden olmalı ve canlı test veritabanıyla aynı olamaz: aksi halde `DROP DATABASE` onu siler. */
    public static function assertDistinctFromLive(string $sideDatabase, string $liveDatabase): void
    {
        if (! str_contains($sideDatabase, '_testing')) {
            throw new RuntimeException("Yan veritabanı test ailesinden olmalı (`_testing` içermeli): \"{$sideDatabase}\".");
        }

        if ($sideDatabase === $liveDatabase) {
            throw new RuntimeException('Yan veritabanı, canlı test veritabanıyla aynı olamaz.');
        }
    }
}
