<?php

namespace App\Support\Seo\JsonLd;

use Illuminate\Support\Facades\Lang;

/**
 * Ağ gerektirmeyen yapısal veri denetimi: her tür için zorunlu alanları (config/seo.php `schema_required`) kontrol eder.
 * Bulgular bilgilendiricidir; kaydı engellemez.
 */
final class JsonLdValidator
{
    /**
     * @param  array<string, mixed>  $document  `toArray()` çıktısı veya tek düğüm.
     * @return list<string> Bulgu iletileri (boşsa sorun yok).
     */
    public function validate(array $document): array
    {
        $nodes = $document['@graph'] ?? [$document];
        $required = config('seo.schema_required');
        $findings = [];

        foreach ($nodes as $node) {
            foreach ((array) ($node['@type'] ?? []) as $type) {
                foreach ($required[$type] ?? [] as $field) {
                    if (blank($node[$field] ?? null)) {
                        $findings[] = __('seo.validation.jsonld.missing_field', ['type' => $type, 'field' => $field]);
                    }
                }

                if ($type === 'BreadcrumbList' && count($node['itemListElement'] ?? []) < 2) {
                    $findings[] = __('seo.validation.jsonld.breadcrumb_items');
                }
            }
        }

        return $findings;
    }

    /** `@context` izin listesinde mi (config/seo.php `jsonld_contexts`); başka bağlam URI'leri yüklenmez. */
    public static function isAllowedContext(mixed $context): bool
    {
        return is_string($context) && in_array(rtrim($context, '/'), array_map(fn (string $allowed): string => rtrim($allowed, '/'), config('seo.jsonld_contexts')), true);
    }

    /** Elle girilen JSON-LD için sert denetim: geçerli JSON nesnesi, izinli `@context`, `</script>` yasak. Hata iletisi veya null. */
    public function validateCustom(string $json): ?string
    {
        if (stripos($json, '</script') !== false) {
            return __('seo.validation.jsonld.script_tag');
        }

        $decoded = json_decode($json, true);

        if (! is_array($decoded)) {
            return __('seo.validation.jsonld.invalid_json');
        }

        if (blank($decoded['@context'] ?? null)) {
            return Lang::string('seo.validation.jsonld.context_required');
        }

        return self::isAllowedContext($decoded['@context']) ? null : Lang::string('seo.validation.jsonld.context_schema');
    }

    /**
     * Elle girilen JSON-LD'yi sayfaya basılacak güvenli biçime çevirir: çözülüp `<`, `>` ve `&` kaçışlı olarak
     * yeniden kodlanır; ham giriş dizesi asla çıktıya girmez. Geçersiz belgede null.
     */
    public function sanitizeCustom(string $json): ?string
    {
        if ($this->validateCustom($json) !== null) {
            return null;
        }

        return json_encode(json_decode($json, true), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
    }
}
