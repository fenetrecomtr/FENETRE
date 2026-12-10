<?php

namespace App\Support\Lang;

/**
 * Dil dosyalarının yerel kalite denetimi (LangAudit'in anahtar/yer tutucu tutarlılığını tamamlar):
 * çevrilmemiş (İngilizce kalmış) metin, resmî hitap, tipografi, emoji, terminoloji ve UI başlık biçimi.
 * Yalnızca dosya değerlerini inceler; panel düzenlemeleri (translation_overrides) dahil değildir.
 */
final class LangQualityAudit
{
    public const UNTRANSLATED = 'untranslated';

    public const ENGLISH_LEAK = 'english_leak';

    public const INFORMAL_ADDRESS = 'informal_address';

    public const TYPOGRAPHY = 'typography';

    public const EMOJI = 'emoji';

    public const TERMINOLOGY = 'terminology';

    public const TITLE_CASE = 'title_case';

    /** Çevirilerin İngilizce kalıp kalmadığını anlamak için karşılaştırılan referans dil. */
    private const ENGLISH = 'en';

    /**
     * Tohum metin grupları: içerik parmak izi (`SeedFingerprint`) ile mühürlüdür; boşluk karakterini değiştirmek `site:seed-refresh`
     * eşleşmesini bozar. Bu gruplarda U+00A0/U+202F karışık kullanımı kabul edilir (ayrım yalnız diğer gruplarda zorunludur).
     */
    private const SEALED_GROUPS = ['cms_seed', 'cms_seed_blog', 'cms_seed_catalog', 'cms_seed_modules', 'cms_seed_system', 'site_defaults'];

    /** Dil içinde asla görünmemesi gereken İngilizce işlev sözcükleri (diğer dillerde anlamı olmayanlar). */
    private const ENGLISH_STOPWORDS = '/\b(the|and|your|with|this|that|have|been|will|are|please|click|from|you|could|should|would)\b/iu';

    /**
     * Dil => yasak (samimi hitap) kalıpları: ürün metni her dilde resmî hitap kullanır.
     * Tüm kalıplar büyük/küçük harfe duyarlıdır; "Ihr/ihr" gibi iki anlamlı sözcükler bilerek dışarıda bırakılmıştır.
     */
    private const INFORMAL_PATTERNS = [
        'nl' => '/\b(je|jij|jouw|jullie|Je|Jouw)\b/u',
        'de' => '/\b(du|Du|dein|deine|deinen|deinem|deiner|deines|dich|euch|eure|euer)\b/u',
        'fr' => '/\b(tu|toi|ton|ta|tes)\b/u',
    ];

    /** Dil => terminoloji kuralı: yasak kalıp ve doğru karşılığı (proje sözlüğü tek terim kullanır). */
    private const TERMINOLOGY_RULES = [
        'tr' => [
            'pattern' => '/\b[Şş]ifre(?!l)(?!si çözül)/u',
            'detail' => '"Şifre" yerine "Parola" kullanılır (şifreleme/şifreli hariç)',
        ],
    ];

    /*
     * Başlık biçimi (menü, başlık, düğme, sütun, form etiketi: her sözcük büyük harfle, bağlaç/edat hariç) yalnızca kaynak dilde ve
     * İngilizcede uygulanır; Almanca (isim büyük yazımı), Fransızca ve Felemenkçe'de yerel yazım kuralı geçerlidir.
     */

    /** Başlık biçiminde küçük kalabilen bağlaç/edat/soru eki sözcükleri. */
    private const TITLE_CASE_SMALL_WORDS = [
        'a', 'an', 'the', 'and', 'or', 'but', 'of', 'in', 'on', 'at', 'to', 'for', 'by', 'with', 'as', 'per', 'vs', 'via', 'from', 'into', 'than', 'not', 'yet',
        've', 'veya', 'ile', 'için', 'mı', 'mi', 'mu', 'mü',
    ];

    /** Başlık biçimi kuralının uygulandığı anahtar son ekleri (noktalı anahtarın son bölümleri). */
    private const TITLE_CASE_KEYS = '/(^|\.)(title|label|heading|model|plural|singular|navigation_label|submit|accept|decline|home_link|download|dismiss|save|columns\.[a-z_0-9]+|fields\.[a-z_0-9]+|tabs\.[a-z_0-9]+|sections\.[a-z_0-9]+|actions\.[a-z_0-9]+(\.label)?)$/';

    /** Başlık biçiminden muaf anahtar bölümleri: bunlar cümle niteliğinde ileti başlıklarıdır (RFC 9457 problem başlığı, hata/başarı/boş durum);
     * `props`/`props_typed` tasarım sistemi kataloğunda prop açıklama cümleleridir, arayüz etiketi değildir. */
    private const TITLE_CASE_EXEMPT_SEGMENTS = ['problems', 'errors', 'success', 'empty', 'alert', 'disabled_notification', 'props', 'props_typed'];

    /** Başlık biçiminden muaf tek tek anahtarlar ve nedeni. */
    private const TITLE_CASE_EXEMPT_KEYS = [
        'support_portal.form.fields.website' => 'Bal küpü (honeypot) alanının yönergesi; cümledir',
        'dashboard_data.security.checks.security_txt.title' => 'Dosya adı küçük harfle yazılır',
        'notification_events.seo.security_txt_expiring.label' => 'Dosya adı küçük harfle yazılır',
        'seo_alerts.security_expiry.soon.title' => 'Dosya adı küçük harfle yazılır',
        'seo_alerts.security_expiry.expired.title' => 'Dosya adı küçük harfle yazılır',
        'pwa.fields.ios_splash_enabled' => 'Marka yazımı (iOS)',
        'site_ui.forms.fields.name' => 'Doğrulama iletilerinde :attribute olarak cümle içinde kullanılır',
        'site_ui.forms.fields.message' => 'Doğrulama iletilerinde :attribute olarak cümle içinde kullanılır',
        'billing_panel.subscriptions.actions.now' => 'Parantez içi açıklamalı seçenek',
        'ops_guide.env.iyzico.title' => 'Sağlayıcının marka yazımı küçük harfledir',
        'support_panel.actions.anonymize_all' => 'Onay kutusu etiketi; cümledir',
    ];

    /** Cümle imi veya yer tutucu ile başlayan/biten değerler başlık değil iletidir. */
    private const SENTENCE_LIKE = '/[.!?:;,]|^:/u';

    public function __construct(private readonly LangFiles $files) {}

    /**
     * @return list<array{type: string, locale: string, group: string, key: string, detail: string}>
     */
    public function run(): array
    {
        $issues = [];
        $source = $this->files->groups(Locales::source());

        foreach (Locales::codes() as $locale) {
            foreach ($source as $group) {
                foreach ($this->files->flat($locale, $group) as $key => $value) {
                    array_push($issues, ...$this->checkValue($locale, $group, $key, $value));
                }
            }
        }

        return [...$issues, ...$this->checkUntranslated()];
    }

    /**
     * Çevirisi İngilizceyle birebir aynı olan değerler (marka, kısaltma ve alıntı sözcük izin listesi dışında).
     *
     * @return list<array{type: string, locale: string, group: string, key: string, detail: string}>
     */
    private function checkUntranslated(): array
    {
        if (! Locales::isSupported(self::ENGLISH)) {
            return [];
        }

        $issues = [];

        foreach ($this->files->groups(self::ENGLISH) as $group) {
            $english = $this->files->flat(self::ENGLISH, $group);

            foreach (array_diff(Locales::codes(), [self::ENGLISH]) as $locale) {
                foreach ($this->files->flat($locale, $group) as $key => $value) {
                    $reference = $english[$key] ?? null;

                    if ($reference === null || ! $this->isUntranslated($locale, $reference, $value)) {
                        continue;
                    }

                    $issues[] = $this->issue(self::UNTRANSLATED, $locale, $group, $key, "İngilizce ile aynı: {$value}");
                }
            }
        }

        return $issues;
    }

    private function isUntranslated(string $locale, string $reference, string $value): bool
    {
        $normalized = mb_strtolower(trim($value));

        if ($normalized !== mb_strtolower(trim($reference))) {
            return false;
        }

        // Yer tutucular çıkarılınca anlamlı bir sözcük kalmıyorsa (yalnızca sayı, simge, yer tutucu) çevirilecek bir şey yoktur.
        if (! preg_match('/\p{L}{3,}/u', $this->mask($value)[0])) {
            return false;
        }

        return ! LangQualityAllowlist::allows($locale, $normalized);
    }

    /** @return list<array{type: string, locale: string, group: string, key: string, detail: string}> */
    private function checkValue(string $locale, string $group, string $key, string $value): array
    {
        [$masked] = $this->mask($value);
        $issues = [];

        if (preg_match('/[\x{1F000}-\x{1FFFF}\x{2600}-\x{27BF}\x{FE0F}]/u', $value)) {
            $issues[] = $this->issue(self::EMOJI, $locale, $group, $key, 'Emoji kullanılamaz; yalnızca Heroicons ikon seti');
        }

        if ($locale !== self::ENGLISH && preg_match(self::ENGLISH_STOPWORDS, $masked, $match)) {
            $issues[] = $this->issue(self::ENGLISH_LEAK, $locale, $group, $key, "İngilizce sözcük: {$match[0]}");
        }

        if (isset(self::INFORMAL_PATTERNS[$locale]) && preg_match(self::INFORMAL_PATTERNS[$locale], $masked, $match)) {
            $issues[] = $this->issue(self::INFORMAL_ADDRESS, $locale, $group, $key, "Samimi hitap: {$match[0]}");
        }

        if (isset(self::TERMINOLOGY_RULES[$locale]) && preg_match(self::TERMINOLOGY_RULES[$locale]['pattern'], $masked)) {
            $issues[] = $this->issue(self::TERMINOLOGY, $locale, $group, $key, self::TERMINOLOGY_RULES[$locale]['detail']);
        }

        foreach ($this->typographyProblems($locale, $group, $masked) as $problem) {
            $issues[] = $this->issue(self::TYPOGRAPHY, $locale, $group, $key, $problem);
        }

        $titleProblem = $this->titleCaseProblem($locale, "{$group}.{$key}", $masked);

        if ($titleProblem !== null) {
            $issues[] = $this->issue(self::TITLE_CASE, $locale, $group, $key, $titleProblem);
        }

        return $issues;
    }

    /** @return list<string> */
    private function typographyProblems(string $locale, string $group, string $masked): array
    {
        $problems = [];

        if (preg_match("/(?<=[\\p{L}\\d\x02])'(?=\\p{L})/u", $masked)) {
            $problems[] = 'Düz kesme işareti yerine ’ kullanılmalı';
        }

        // HTML/kod içeren değerlerde düz tırnak öznitelik sınırlayıcısı olabilir.
        $isMarkup = (bool) preg_match('/[<`\\\\]/', $masked);

        // Düzyazı içinde geçen kod öznitelik değerleri (alt="", live="off") düz ASCII tırnakla yazılır; tipografik tırnak koda aykırıdır.
        $withoutAttributes = (string) preg_replace('/[\w-]+="[^"]*"/u', '', $masked);

        if (! $isMarkup && str_contains($withoutAttributes, '"')) {
            $problems[] = 'Düz çift tırnak yerine dile uygun tırnak (“ ”, „ “, « ») kullanılmalı';
        }

        // Fransızca: ; ? ! öncesinde ince (U+202F), : öncesinde ve « » içinde tam bölünemeyen boşluk (U+00A0) gerekir.
        if ($locale === 'fr' && ! str_contains($masked, ' @ ')) {
            if (preg_match('/ [:;?!](?=\s|$|»|\x{00A0})/u', $masked)) {
                $problems[] = 'Fransızca: ; : ? ! öncesinde bölünemeyen boşluk (U+00A0/U+202F) kullanılmalı';
            }

            if (! in_array($group, self::SEALED_GROUPS, true) && preg_match('/\x{00A0}[;?!]|\x{202F}:/u', $masked)) {
                $problems[] = 'Fransızca: ; ? ! öncesinde ince (U+202F), : öncesinde tam bölünemeyen boşluk (U+00A0) kullanılmalı';
            }

            if (preg_match('/«(?!\x{00A0})|(?<!\x{00A0})»/u', $masked)) {
                $problems[] = 'Fransızca: « » içinde bölünemeyen boşluk (U+00A0) kullanılmalı';
            }
        }

        return $problems;
    }

    private function titleCaseProblem(string $locale, string $fullKey, string $masked): ?string
    {
        if ($locale !== self::ENGLISH && $locale !== Locales::source()) {
            return null;
        }

        [$group, $key] = explode('.', $fullKey, 2);

        if (! preg_match(self::TITLE_CASE_KEYS, $key)
            || isset(self::TITLE_CASE_EXEMPT_KEYS[$fullKey])
            || array_intersect(explode('.', $key), self::TITLE_CASE_EXEMPT_SEGMENTS) !== []
            || preg_match(self::SENTENCE_LIKE, $masked)
            || count(preg_split('/\s+/u', trim($masked), -1, PREG_SPLIT_NO_EMPTY) ?: []) > 7) {
            return null;
        }

        $offending = [];

        foreach (preg_split('/[\s\/]+/u', (string) preg_replace('/\([^)]*\)/u', '', $masked), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $position => $word) {
            $isSmall = $position > 0 && in_array(mb_strtolower($word), self::TITLE_CASE_SMALL_WORDS, true);

            if (preg_match('/^\p{Ll}/u', $word) && ! $isSmall && ! str_contains($word, '.')) {
                $offending[] = $word;
            }
        }

        return $offending === [] ? null : 'Her sözcük büyük harfle başlamalı: '.implode(', ', $offending);
    }

    /**
     * Yer tutucuları ({{ yol }} ve :ad) ayırıcı karakterlerle maskeler; kural kalıpları yer tutucu içeriğine takılmaz.
     *
     * @return array{0: string, 1: list<string>}
     */
    private function mask(string $value): array
    {
        $holders = [];

        $masked = preg_replace_callback('/\{\{.*?\}\}|:[A-Za-z_]+/', function (array $match) use (&$holders): string {
            $holders[] = $match[0];

            return "\x01".(count($holders) - 1)."\x02";
        }, $value);

        return [$masked, $holders];
    }

    /** @return array{type: string, locale: string, group: string, key: string, detail: string} */
    private function issue(string $type, string $locale, string $group, string $key, string $detail): array
    {
        return compact('type', 'locale', 'group', 'key', 'detail');
    }
}
