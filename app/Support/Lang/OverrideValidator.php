<?php

namespace App\Support\Lang;

use App\Auth\Permission;
use Illuminate\Support\Facades\Gate;

/**
 * Panelden girilen çeviri değerlerinin güvenlik ve biçim denetimi. Hem düzenleme arayüzünde
 * (TranslationEditor) hem de depoya yazmadan hemen önce (OverrideStore) aynı kurallar uygulanır:
 *
 * - Güvenlik metinleri (config locales.readonly_groups) panelden değiştirilemez.
 * - Kritik gruplar (CRITICAL_GROUPS: e-posta, onay penceresi, kullanıcı ve günlük metinleri) yalnızca
 *   `translations.manage_critical` iznine sahip kullanıcıdan kabul edilir; çevirmen rolü bunları değiştiremez.
 * - Çeviri bağlantı içeremez: kaynakta olmayan bir bağlantı ("[metin](adres)", http(s)://, mailto:, www.) reddedilir
 *   (e-postalar Markdown olarak işlendiği için kimlik avı bağlantısı sokmanın yoludur).
 * - Çeviri düz metindir: "<" veya ">" içeren değer reddedilir (HTML/script enjeksiyonu).
 * - Yer tutucular kaynakla aynı olmalıdır.
 * - Çoğul sözdizimi ("|" ayırıcısı ile {n} ve [n,m] seçicileri) kaynakla aynı yapıda olmalıdır.
 */
final class OverrideValidator
{
    /** Tek bir çeviri metninin üst sınırı. */
    public const MAX_LENGTH = 5000;

    /**
     * Davranışı veya güveni etkileyen çeviri grupları (dosya adları). Değiştirmek için ayrıca
     * `translations.manage_critical` izni (ve panelde parola doğrulaması) gerekir.
     */
    public const CRITICAL_GROUPS = ['security', 'users', 'activity', 'permissions', 'profile', 'shortcuts', 'translations'];

    /** Bağlantı kalıpları: Markdown bağlantısı, mutlak adres, mailto: ve www. ile başlayan adres. */
    private const LINK_PATTERN = '/\]\(|https?:\/\/|mailto:|\bwww\./i';

    /** Çoğul seçicileri: segment başındaki {n} veya [n,m] / [n,*] ifadeleri. */
    private const PLURAL_SELECTOR = '/(?:^|\|)\s*(\{[^{}]*\}|\[[^\[\]]*\])/u';

    public function __construct(private readonly LangFiles $files) {}

    /** Grup panelden düzenlenebilir mi (güvenlik grupları salt-okunurdur). */
    public function isEditable(string $group): bool
    {
        return ! in_array($group, (array) config('locales.readonly_groups', []), true);
    }

    /** Grup kritik mi (değiştirmek `translations.manage_critical` ister). */
    public function isCritical(string $group): bool
    {
        return in_array($group, self::CRITICAL_GROUPS, true);
    }

    /** Geçerli kullanıcı grubu değiştirebilir mi: salt-okunur değil ve kritikse kritik izni var. */
    public function canManage(string $group): bool
    {
        return $this->isEditable($group)
            && (! $this->isCritical($group) || Gate::allows(Permission::TranslationsManageCritical->value));
    }

    /** Değeri doğrular; hata iletisini veya geçerliyse null döndürür. */
    public function error(string $group, string $key, string $value): ?string
    {
        if (! $this->isEditable($group)) {
            return __('translations.validation.readonly_group', ['group' => $group]);
        }

        if (! $this->canManage($group)) {
            return __('translations.validation.critical_group', ['group' => $group]);
        }

        if (mb_strlen($value) > self::MAX_LENGTH) {
            return __('translations.validation.too_long', ['max' => self::MAX_LENGTH]);
        }

        if (str_contains($value, '<') || str_contains($value, '>')) {
            return __('translations.validation.no_html');
        }

        $reference = $this->files->flat(Locales::source(), $group)[$key] ?? '';

        if (preg_match_all(self::LINK_PATTERN, $value) > preg_match_all(self::LINK_PATTERN, $reference)) {
            return __('translations.validation.no_links');
        }

        $placeholders = PlaceholderValidator::compare($reference, $value);

        if ($placeholders['missing'] !== [] || $placeholders['unexpected'] !== []) {
            return __('translations.validation.placeholders', [
                'expected' => implode(' ', PlaceholderValidator::tokens($reference)) ?: '-',
            ]);
        }

        if ($this->pluralShape($reference) !== $this->pluralShape($value)) {
            return __('translations.validation.plural', ['expected' => $this->describeShape($reference)]);
        }

        return null;
    }

    /**
     * Çoğul yapısı: segment sayısı ve sıralı seçiciler. Çoğulsuz metinler [1, []] döndürür.
     *
     * @return array{int, list<string>}
     */
    private function pluralShape(string $text): array
    {
        preg_match_all(self::PLURAL_SELECTOR, $text, $matches);

        return [substr_count($text, '|') + 1, array_map(fn (string $selector): string => preg_replace('/\s+/', '', $selector), $matches[1])];
    }

    /** Hata iletisinde gösterilen beklenen çoğul yapısı. */
    private function describeShape(string $reference): string
    {
        [$segments, $selectors] = $this->pluralShape($reference);

        return $selectors === [] ? (string) $segments : $segments.' ('.implode(' ', $selectors).')';
    }
}
