<?php

namespace App\Services\Search\Panel;

use App\Services\Search\SearchTextFolder;
use Illuminate\Support\HtmlString;

/**
 * Sonuç metninde aranan sözcükleri `<mark>` ile vurgular. Güvenlik: metin PARÇA PARÇA kaçışlanır (`e()`), `<mark>`
 * etiketini yalnız bu sınıf ekler; kullanıcı metni hiçbir zaman ham HTML olarak çıkmaz.
 *
 * Eşleştirme dizinle aynı katlamayı kullanır (`SearchTextFolder`): "isik" araması "IŞIK" sözcüğünü vurgular. Katlama
 * karakter karakter yapılır ve her katlanmış karakter özgün karakterine eşlenir; böylece vurgu özgün yazımda doğru yere düşer.
 */
final class MatchHighlighter
{
    /** Vurgulanacak en çok sözcük sayısı (girdi istemci kontrollüdür). */
    private const MAX_TERMS = 5;

    /** @param  string  $foldedQuery  `SearchQuery::$folded` (katlanmış, joker karakterlerden arınmış). */
    public static function highlight(string $text, string $foldedQuery): HtmlString
    {
        $terms = array_slice(array_values(array_filter(explode(' ', $foldedQuery), fn (string $term): bool => $term !== '')), 0, self::MAX_TERMS);
        $characters = mb_str_split($text);

        if ($terms === [] || $characters === []) {
            return new HtmlString(e($text));
        }

        [$folded, $origin] = self::fold($characters);
        $marked = self::markedCharacters($folded, $origin, $terms);

        if ($marked === []) {
            return new HtmlString(e($text));
        }

        $html = '';
        $open = false;

        foreach ($characters as $index => $character) {
            $isMarked = isset($marked[$index]);

            if ($isMarked && ! $open) {
                $html .= '<mark>';
            } elseif (! $isMarked && $open) {
                $html .= '</mark>';
            }

            $open = $isMarked;
            $html .= e($character);
        }

        return new HtmlString($html.($open ? '</mark>' : ''));
    }

    /**
     * Her özgün karakteri katlar; katlanmış karakter dizisi ile her birinin özgün karakter sırasını döndürür.
     *
     * @param  list<string>  $characters
     * @return array{0: list<string>, 1: list<int>}
     */
    private static function fold(array $characters): array
    {
        $folded = [];
        $origin = [];

        foreach ($characters as $index => $character) {
            $piece = preg_match('/^\s$/u', $character) === 1 ? ' ' : SearchTextFolder::fold($character);

            foreach (mb_str_split($piece) as $foldedCharacter) {
                $folded[] = $foldedCharacter;
                $origin[] = $index;
            }
        }

        return [$folded, $origin];
    }

    /**
     * @param  list<string>  $folded
     * @param  list<int>  $origin
     * @param  list<string>  $terms
     * @return array<int, true> Vurgulanacak özgün karakter sıraları.
     */
    private static function markedCharacters(array $folded, array $origin, array $terms): array
    {
        $haystack = implode('', $folded);
        $marked = [];

        foreach ($terms as $term) {
            $length = mb_strlen($term);
            $offset = 0;

            while (($position = mb_strpos($haystack, $term, $offset)) !== false) {
                for ($i = $position; $i < $position + $length; $i++) {
                    $marked[$origin[$i]] = true;
                }

                $offset = $position + $length;
            }
        }

        return $marked;
    }
}
