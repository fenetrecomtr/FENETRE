<?php

namespace App\Support\DesignSystem;

/**
 * Çizilmiş bir slotun düz metni: etiketler atılır, HTML varlıkları çözülür. Erişilebilir adlarda kullanılır; sonuç yeniden
 * kaçışlanacağından varlıklar çözülmezse `&` ve kesme işareti ekran okuyucuya "&amp;" gibi okunurdu.
 */
final class PlainText
{
    public static function of(mixed $content): string
    {
        $text = html_entity_decode(strip_tags((string) $content), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
