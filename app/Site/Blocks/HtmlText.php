<?php

namespace App\Site\Blocks;

/** Temizlenmiş zengin metin HTML'inden düz metin ve Markdown çıkarımı (arama dizini, GEO Markdown ikizi). */
final class HtmlText
{
    /** Etiketsiz, boşlukları sadeleşmiş düz metin. */
    public static function plain(string $html): string
    {
        $spaced = (string) preg_replace('#</?(p|div|br|li|ul|ol|h[1-6]|tr|td|th|blockquote|table)[^>]*>#i', ' ', $html);
        $text = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** İzinli etiket kümesinin (başlık, paragraf, liste, bağlantı, vurgu, alıntı) Markdown karşılığı. */
    public static function markdown(string $html): string
    {
        $text = $html;

        foreach ([2, 3, 4] as $level) {
            $text = (string) preg_replace_callback(
                "#<h{$level}[^>]*>(.*?)</h{$level}>#is",
                fn (array $m): string => "\n\n".str_repeat('#', $level).' '.self::plain($m[1])."\n\n",
                $text,
            );
        }

        $text = (string) preg_replace_callback('#<a [^>]*href="([^"]*)"[^>]*>(.*?)</a>#is', fn (array $m): string => '['.self::plain($m[2]).']('.$m[1].')', $text);
        $text = (string) preg_replace('#<(strong|b)>(.*?)</\1>#is', '**$2**', $text);
        $text = (string) preg_replace('#<(em|i)>(.*?)</\1>#is', '*$2*', $text);
        $text = (string) preg_replace('#<li[^>]*>(.*?)</li>#is', "\n- $1", $text);
        $text = (string) preg_replace('#<blockquote[^>]*>(.*?)</blockquote>#is', "\n\n> $1\n\n", $text);
        // Liste sonu da paragraf sonudur: izleyen metin son maddeye yapışmaz.
        $text = (string) preg_replace('#</(p|ul|ol)>|<br\s*/?>#i', "\n\n", $text);

        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $text));
    }
}
