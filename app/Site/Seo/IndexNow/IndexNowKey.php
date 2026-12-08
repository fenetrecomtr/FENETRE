<?php

namespace App\Site\Seo\IndexNow;

use App\Models\SeoTextFile;
use App\Settings\SeoSettings;
use App\Support\Seo\Enums\TextFileKey;
use App\Support\Seo\Enums\TextFileMode;
use Illuminate\Support\Str;

/**
 * IndexNow doğrulama anahtarı ve anahtar dosyası (`/{anahtar}.txt`). Anahtar ilk açılışta rastgele üretilir ve
 * ayara yazılır; dosya, panelin özel `.txt` kaydı olarak tutulur (mevcut metin dosyası altyapısı servis eder).
 * Özellik kapanınca dosya yayından kalkar; anahtar korunur (yeniden açınca aynı kalır).
 */
final class IndexNowKey
{
    public function __construct(private readonly SeoSettings $settings) {}

    /** Ayarla uyumlu hale getirir: açıksa anahtar + etkin dosya, kapalıysa dosya devre dışı. */
    public function sync(): void
    {
        if ($this->settings->indexnow_enabled && blank($this->settings->indexnow_key)) {
            $this->settings->indexnow_key = Str::lower(Str::random(32));
            $this->settings->save();
        }

        $key = (string) $this->settings->indexnow_key;

        if ($key === '') {
            return;
        }

        // Anahtar değiştiyse eski dosyalar devre dışı kalır.
        SeoTextFile::query()->where('key', TextFileKey::Custom->value)->where('title', self::TITLE_MARK)
            ->where('path', '!=', $key.'.txt')->update(['is_enabled' => false]);

        $file = SeoTextFile::query()->where('path', $key.'.txt')->first() ?? SeoTextFile::register([
            'key' => TextFileKey::Custom,
            'path' => $key.'.txt',
            'title' => self::TITLE_MARK,
            'mode' => TextFileMode::Manual,
            'content_before' => $key,
        ]);

        $file->forceFill(['is_enabled' => $this->settings->indexnow_enabled])->save();
    }

    /** Anahtar dosyası kaydının işareti (panelde ayırt etmek ve eski anahtarları kapatmak için). */
    private const TITLE_MARK = 'indexnow';
}
