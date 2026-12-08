<?php

namespace App\Support\Lang;

use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;

/**
 * Çeviri düzenleme kuralları: yalnızca kaynak dilde var olan anahtarlar ve desteklenen diller düzenlenir,
 * güvenlik grupları salt-okunurdur, değerler düz metin olup yer tutucu ve çoğul yapısı kaynakla uyumlu olmalıdır
 * (denetim OverrideValidator'dadır). Dosyalar değişmez; değerler veritabanına yazılır.
 */
final class TranslationEditor
{
    /** Tek bir çeviri metninin üst sınırı. */
    public const MAX_LENGTH = OverrideValidator::MAX_LENGTH;

    public function __construct(
        private readonly LangFiles $files,
        private readonly OverrideStore $overrides,
        private readonly OverrideValidator $validator,
    ) {}

    /**
     * Bir anahtarın dillerdeki değerlerini kaydeder. Boş değer veya dosya değeriyle aynı değer,
     * panel düzenlemesini kaldırır (dosya değerine dönüş).
     *
     * @param  array<string, string|null>  $values  dil => metin
     */
    public function save(string $group, string $key, array $values, ?int $userId = null): void
    {
        $this->assertKeyExists($group, $key);
        $this->assertEditable($group);

        foreach ($values as $locale => $value) {
            $this->assertLocale($locale);

            $value = trim((string) $value);
            $fileValue = $this->files->flat($locale, $group)[$key] ?? '';

            if ($value === '' || $value === $fileValue) {
                $this->overrides->forget($locale, $group, $key);

                continue;
            }

            $this->assertValid($group, $key, $value);
            $this->overrides->put($locale, $group, $key, $value, $userId);
        }
    }

    /** Anahtarın tüm dillerdeki panel düzenlemelerini siler. */
    public function revert(string $group, string $key): void
    {
        $this->assertKeyExists($group, $key);
        $this->assertEditable($group);
        $this->overrides->forgetKey($group, $key);
    }

    /** Panelden düzenlenebilir bir grup mu (güvenlik metinleri salt-okunurdur). */
    public function isEditable(string $group): bool
    {
        return $this->validator->isEditable($group);
    }

    /** Grup kritik mi (değiştirmek ayrıca `translations.manage_critical` ve parola doğrulaması ister). */
    public function isCritical(string $group): bool
    {
        return $this->validator->isCritical($group);
    }

    /** Geçerli kullanıcı grubu panelden değiştirebilir mi (salt-okunur ve kritik grup izni dahil). */
    public function canManage(string $group): bool
    {
        return $this->validator->canManage($group);
    }

    /** Bir değeri doğrular; hata iletisini veya geçerliyse null döndürür. */
    public function validationError(string $group, string $key, string $value): ?string
    {
        return $this->validator->error($group, $key, $value);
    }

    /**
     * Dışa aktarım verisi: dil => "grup.anahtar" => metin.
     *
     * @return array<string, array<string, string>>
     */
    public function export(bool $overridesOnly, TranslationCatalog $catalog): array
    {
        $export = array_fill_keys(Locales::codes(), []);

        foreach ($catalog->rows() as $row) {
            foreach (Locales::codes() as $locale) {
                if ($overridesOnly && ! $row["overridden_{$locale}"]) {
                    continue;
                }

                $export[$locale][$row['full']] = $row["value_{$locale}"];
            }
        }

        return $export;
    }

    private function assertValid(string $group, string $key, string $value): void
    {
        $error = $this->validationError($group, $key, $value);

        if ($error !== null) {
            throw new InvalidArgumentException($error);
        }
    }

    private function assertEditable(string $group): void
    {
        if (! $this->validator->isEditable($group)) {
            throw new InvalidArgumentException("Salt-okunur çeviri grubu: {$group}");
        }

        if (! $this->validator->canManage($group)) {
            throw new AuthorizationException(__('translations.validation.critical_group', ['group' => $group]));
        }
    }

    private function assertLocale(string $locale): void
    {
        if (! Locales::isSupported($locale)) {
            throw new InvalidArgumentException("Desteklenmeyen dil: {$locale}");
        }
    }

    private function assertKeyExists(string $group, string $key): void
    {
        if (! array_key_exists($key, $this->files->flat(Locales::source(), $group))) {
            throw new InvalidArgumentException("Bilinmeyen çeviri anahtarı: {$group}.{$key}");
        }
    }
}
