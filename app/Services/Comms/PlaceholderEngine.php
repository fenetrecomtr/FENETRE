<?php

namespace App\Services\Comms;

use App\Support\Money;
use Carbon\Exceptions\InvalidFormatException;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Güvenli yer tutucu değiştirici. Şablon metnindeki `{{ yol.alt }}` ifadelerini beyaz listedeki değişkenlerle doldurur.
 *
 * Güvenlik: bu bir şablon DİLİ DEĞİL, düz değiştiricidir. Blade/PHP/ifade/koşul/döngü yoktur; `{{ 7*7 }}` gibi
 * tanıma uymayan ifadeler olduğu gibi kalır. Değerler bağlama göre kaçışlanır (HTML'de `e()`, düz metinde etiketsiz)
 * ve tek satıra indirilir; beyaz liste dışı değişken boş metin olur.
 * Yardımcılar: `{{ date:yol }}` (alıcı dilinde tarih), `{{ datetime:yol }}` (tarih + saat), `{{ money:yol }}` (alıcı dilinde para),
 * `{{ days:yol }}` (gün sayısı alıcı dilinde tekil/çoğul: `1 day` / `5 days`).
 */
final class PlaceholderEngine
{
    /** Tek tanım: isteğe bağlı yardımcı öneki + küçük harfli noktalı yol. */
    private const PATTERN = '/\{\{\s*(?:(date|datetime|money|days):)?([a-z][a-z0-9_]*(?:\.[a-z][a-z0-9_]*)*)\s*\}\}/';

    private const MAX_VALUE_LENGTH = 1000;

    /**
     * Metindeki yer tutucu yolları (yardımcı öneki olmadan, benzersiz).
     *
     * @return list<string>
     */
    public function paths(string $text): array
    {
        preg_match_all(self::PATTERN, $text, $matches);

        return array_values(array_unique($matches[2]));
    }

    /**
     * Beyaz liste dışında kalan yollar; şablon kaydedilirken doğrulama için kullanılır.
     *
     * @param  list<string>  $allowed
     * @return list<string>
     */
    public function unknownPaths(string $text, array $allowed): array
    {
        return array_values(array_diff($this->paths($text), $allowed));
    }

    /**
     * @param  array<string, mixed>  $data  İç içe dizi ya da noktalı düz anahtarlar
     * @param  list<string>  $allowed  İzin verilen yollar
     */
    public function render(string $text, array $data, string $locale, RenderMode $mode, array $allowed): string
    {
        return (string) preg_replace_callback(self::PATTERN, function (array $match) use ($data, $locale, $mode, $allowed): string {
            [, $helper, $path] = $match;

            if (! in_array($path, $allowed, true)) {
                Log::warning('comms.placeholder_not_allowed', ['path' => $path]);

                return '';
            }

            $value = $this->format($this->lookup($data, $path), $helper, $locale);

            return $mode === RenderMode::Html ? e($value) : $this->plain($value);
        }, $text);
    }

    /**
     * Değerler yerine konmadan önce metni olduğu gibi bırakıp yalnız yer tutucuları boşaltır (gizli alan temizliği için).
     *
     * @param  list<string>  $paths  Boşaltılacak yollar
     */
    public function redact(string $text, array $paths, string $replacement = ''): string
    {
        return (string) preg_replace_callback(self::PATTERN, fn (array $match): string => in_array($match[2], $paths, true) ? $replacement : $match[0], $text);
    }

    /** @param  array<string, mixed>  $data */
    private function lookup(array $data, string $path): mixed
    {
        return array_key_exists($path, $data) ? $data[$path] : data_get($data, $path);
    }

    private function format(mixed $value, ?string $helper, string $locale): string
    {
        if ($value instanceof LocalizedLabels) {
            $value = $value->in($locale);
        }

        if ($helper === 'money' || $value instanceof Money) {
            return $value instanceof Money ? $value->format($locale) : '';
        }

        if ($value instanceof DateTimeInterface) {
            $format = config('locales.date_formats.'.$locale, 'Y-m-d');
            $format = is_string($format) ? $format : 'Y-m-d';

            return $value->format($helper === 'datetime' ? $format.' H:i' : $format);
        }

        if ($helper === 'days') {
            return is_numeric($value) ? trans_choice('comms.units.days', (int) $value, ['count' => (int) $value], $locale) : '';
        }

        if ($helper === 'date' || $helper === 'datetime') {
            return $this->formatDateString($value, $helper, $locale);
        }

        if (is_bool($value) || $value === null || is_array($value) || is_object($value) && ! method_exists($value, '__toString')) {
            return '';
        }

        return mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $value)), 0, self::MAX_VALUE_LENGTH);
    }

    /** Tarih yardımcısına metin (ISO tarih) verildiyse ayrıştırıp alıcı dilinde biçimler; ayrıştırılamazsa boş döner. */
    private function formatDateString(mixed $value, string $helper, string $locale): string
    {
        if (! is_string($value) || trim($value) === '') {
            return '';
        }

        try {
            return $this->format(Carbon::parse($value), $helper, $locale);
        } catch (InvalidFormatException) {
            return '';
        }
    }

    private function plain(string $value): string
    {
        return trim(strip_tags($value));
    }
}
