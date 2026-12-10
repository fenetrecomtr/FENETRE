<?php

namespace Tests\Support\Security;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * HTML çıktısını DOM olarak ayrıştırıp "çalıştırılabilir" saldırı izlerini arar. Metin düzeyinde arama yanlış pozitif verir
 * (öznitelik değeri içindeki `onerror=` bir olay işleyicisi değildir); burada yalnız gerçek öznitelik/eleman bağlamı sayılır.
 */
final class HtmlProbe
{
    /** Çalıştırılmayan veri betiği türleri (JSON-LD vb.): gövdelerindeki işaretçi XSS sayılmaz. */
    private const DATA_SCRIPT_TYPES = ['application/ld+json', 'application/json', 'speculationrules', 'importmap'];

    /** İşaretçi çalıştırılabilir bir bağlamda mı? (olay işleyicisi, betik gövdesi, javascript: adresi, enjekte edilmiş eleman) */
    public static function executes(string $html, string $marker = Payloads::XSS_MARKER): bool
    {
        return self::findings($html, $marker) !== [];
    }

    /** @return list<string> Bulunan çalıştırılabilir bağlamların kısa açıklamaları. */
    public static function findings(string $html, string $marker = Payloads::XSS_MARKER): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $found = [];

        foreach ((new DOMXPath($document))->query('//*') ?: [] as $element) {
            if (! $element instanceof DOMElement) {
                continue;
            }

            foreach ($element->attributes ?? [] as $attribute) {
                $name = strtolower($attribute->nodeName);
                $value = $attribute->nodeValue ?? '';

                if (str_starts_with($name, 'on') && str_contains($value, $marker)) {
                    $found[] = "<{$element->nodeName} {$name}>";
                }

                if (in_array($name, ['href', 'src', 'action', 'formaction', 'xlink:href'], true) && preg_match('/^(javascript|vbscript|data):/i', preg_replace('/[\x00-\x20\x7F]+/', '', $value) ?? '') === 1 && str_contains($value, $marker)) {
                    $found[] = "<{$element->nodeName} {$name}=scheme>";
                }
            }

            if (strtolower($element->nodeName) === 'script' && str_contains($element->textContent, $marker)
                && ! in_array(strtolower($element->getAttribute('type')), self::DATA_SCRIPT_TYPES, true)) {
                $found[] = '<script> body';
            }

            // Saldırgan yükünün oluşturduğu eleman: üretim şablonlarında `x-probe` işaretçili `src` hiç bulunmaz.
            if (in_array(strtolower($element->nodeName), ['img', 'svg', 'iframe'], true) && str_contains($element->getAttribute('src').$element->getAttribute('onload'), $marker)) {
                $found[] = "<{$element->nodeName}> injected";
            }
        }

        // JSON-LD gövdesi ham `<`, `>` ya da `</script` içeremez (JSON_HEX_TAG).
        foreach ((new DOMXPath($document))->query('//script[@type="application/ld+json"]') ?: [] as $script) {
            if (str_contains($script->textContent, $marker) && preg_match('/[<>]/', $script->textContent) === 1) {
                $found[] = 'ld+json raw angle bracket';
            }
        }

        return array_values(array_unique($found));
    }
}
