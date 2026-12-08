<?php

namespace App\Site\Search;

use Illuminate\Support\HtmlString;

/**
 * Sonuç parçası ve başlık vurgusu. Sözcük sözcük çalışır: sorgu sözcüğüyle başlayan sözcük (katlanmış karşılaştırma,
 * böylece aksan/Türkçe harf duyarsız) `<mark>` içine alınır. Çıktıdaki tüm metin kaçışlıdır; yalnız `<mark>` etiketi
 * üretilir, bu yüzden HTML olarak basılması güvenlidir.
 */
final class Snippeter
{
    /** Eşleşmeden önce parçaya alınan en çok sözcük sayısı. */
    private const LEAD_WORDS = 8;

    private const ELLIPSIS = '…';

    public function __construct(private readonly QueryNormalizer $normalizer) {}

    /**
     * Gövdeden eşleşme çevresindeki kısa parçayı çıkarıp vurgular; eşleşme yoksa metnin başını verir.
     *
     * @param  list<string>  $tokens  Katlanmış sorgu sözcükleri.
     */
    public function snippet(string $text, array $tokens, int $length = 180): HtmlString
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $first = $this->firstMatch($words, $tokens);
        $start = max(0, $first - self::LEAD_WORDS);
        $out = [];
        $size = 0;

        for ($i = $start; $i < count($words) && $size < $length; $i++) {
            $out[] = $this->wrap($words[$i], $tokens);
            $size += mb_strlen($words[$i]) + 1;
        }

        $html = implode(' ', $out);

        return new HtmlString(($start > 0 ? self::ELLIPSIS.' ' : '').$html.($start + count($out) < count($words) ? ' '.self::ELLIPSIS : ''));
    }

    /**
     * Kısa metindeki (başlık) eşleşen sözcükleri vurgular.
     *
     * @param  list<string>  $tokens
     */
    public function highlight(string $text, array $tokens): HtmlString
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return new HtmlString(implode(' ', array_map(fn (string $word): string => $this->wrap($word, $tokens), $words)));
    }

    /**
     * @param  list<string>  $words
     * @param  list<string>  $tokens
     */
    private function firstMatch(array $words, array $tokens): int
    {
        foreach ($words as $index => $word) {
            if ($this->matches($word, $tokens)) {
                return $index;
            }
        }

        return 0;
    }

    /** @param  list<string>  $tokens */
    private function wrap(string $word, array $tokens): string
    {
        $escaped = e($word);

        return $this->matches($word, $tokens) ? '<mark>'.$escaped.'</mark>' : $escaped;
    }

    /** @param  list<string>  $tokens */
    private function matches(string $word, array $tokens): bool
    {
        $folded = $this->normalizer->fold($word);

        if ($folded === '') {
            return false;
        }

        foreach ($tokens as $token) {
            if (str_starts_with($folded, $token)) {
                return true;
            }
        }

        return false;
    }
}
