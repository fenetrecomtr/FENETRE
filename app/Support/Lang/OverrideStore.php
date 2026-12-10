<?php

namespace App\Support\Lang;

use App\Models\TranslationOverride;
use App\Support\Seo\SeoEpoch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Panelden girilen çeviri değerlerinin (translation_overrides) önbellekli deposu.
 * Her yazma önbelleği ve yüklü çevirileri geçersiz kılar. Değerler yazılmadan önce OverrideValidator'dan geçer;
 * böylece depoya doğrudan yazan kod da güvenlik kurallarını atlayamaz.
 */
final class OverrideStore
{
    private const CACHE_KEY = 'translation_overrides';

    public function __construct(private readonly OverrideValidator $validator) {}

    /**
     * @return array<string, array<string, array<string, string>>> dil => grup => noktalı anahtar => değer
     */
    public function all(): array
    {
        try {
            // `memo()`: aynı istekte (çeviri yöneticisi yüzlerce anahtar okur) veritabanı önbelleğine tek kez gidilir.
            return Cache::memo()->rememberForever(self::CACHE_KEY, fn (): array => $this->load());
        } catch (QueryException) {
            // Kurulum/migrasyon sırasında tablo henüz yoktur: dosya değerleri geçerli kalır.
            return [];
        }
    }

    /** @return array<string, string> */
    public function forGroup(string $locale, string $group): array
    {
        if (in_array($group, (array) config('locales.readonly_groups', []), true)) {
            return [];
        }

        return $this->all()[$locale][$group] ?? [];
    }

    /** @throws InvalidArgumentException Değer güvenlik/biçim kurallarına uymuyorsa. */
    public function put(string $locale, string $group, string $key, string $value, ?int $userId = null): void
    {
        $error = $this->validator->error($group, $key, $value);

        if ($error !== null) {
            throw new InvalidArgumentException($error);
        }

        TranslationOverride::updateOrCreate(
            ['locale' => $locale, 'group' => $group, 'key' => $key],
            ['value' => $value, 'updated_by' => $userId],
        );

        $this->flush();
    }

    public function forget(string $locale, string $group, string $key): void
    {
        $this->deleteThroughModels(TranslationOverride::where(['locale' => $locale, 'group' => $group, 'key' => $key]));

        $this->flush();
    }

    /** Bir anahtarın tüm dillerdeki düzenlemelerini siler (dosya değerine döner). */
    public function forgetKey(string $group, string $key): void
    {
        $this->deleteThroughModels(TranslationOverride::where(['group' => $group, 'key' => $key]));

        $this->flush();
    }

    /**
     * Kayıtları tek tek model üzerinden siler; toplu sorgu model olaylarını tetiklemediği için
     * geri alma işlemi etkinlik günlüğünde (`translations`) iz bırakmaz.
     *
     * @param  Builder<TranslationOverride>  $query
     */
    private function deleteThroughModels(Builder $query): void
    {
        $query->get()->each(fn (TranslationOverride $override): ?bool => $override->delete());
    }

    /** Önbelleği ve bu istekte yüklenmiş çevirileri geçersiz kılar; çizilmiş site sayfaları da eskir (`SeoEpoch`). */
    public function flush(): void
    {
        Cache::memo()->forget(self::CACHE_KEY);
        SeoEpoch::bump();
        app('translator')->setLoaded([]);
    }

    /** @return array<string, array<string, array<string, string>>> */
    private function load(): array
    {
        $overrides = [];

        foreach (TranslationOverride::query()->get(['locale', 'group', 'key', 'value']) as $row) {
            $overrides[$row->locale][$row->group][$row->key] = $row->value;
        }

        return $overrides;
    }
}
