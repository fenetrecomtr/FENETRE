<?php

namespace App\Support\Activity;

/**
 * Bir metin dosyası değişikliğinin etkinlik günlüğü özeti: ham içerik yerine satır FARKI (eklenen/silinen satır sayısı,
 * sınırlı sayıda kırpılmış satır örneği) ve içeriğin sabit özeti (SHA-256). Böylece günlük "ne değişti"yi gösterir,
 * ama içeriğin tamamını (veya uzun metinleri) çoğaltmaz.
 */
final class TextChangeSummary
{
    /** Özette gösterilen en fazla eklenen/silinen satır sayısı (her biri için ayrı). */
    public const MAX_SAMPLE_LINES = 10;

    /** Örnek satırın en çok karakter sayısı; fazlası kırpılır. */
    public const MAX_LINE_LENGTH = 120;

    /**
     * @return array{
     *     lines_added: int,
     *     lines_removed: int,
     *     added: list<string>,
     *     removed: list<string>,
     *     checksum_before: string,
     *     checksum_after: string
     * }
     */
    public static function between(?string $before, ?string $after): array
    {
        $oldLines = self::lines($before);
        $newLines = self::lines($after);

        // Satır çoklu kümeleri: tekrarlanan satırlar sayıca karşılaştırılır.
        $removed = self::subtract($oldLines, $newLines);
        $added = self::subtract($newLines, $oldLines);

        return [
            'lines_added' => count($added),
            'lines_removed' => count($removed),
            'added' => self::sample($added),
            'removed' => self::sample($removed),
            'checksum_before' => hash('sha256', (string) $before),
            'checksum_after' => hash('sha256', (string) $after),
        ];
    }

    /** @return list<string> */
    private static function lines(?string $text): array
    {
        if ($text === null || $text === '') {
            return [];
        }

        return preg_split('/\R/u', rtrim($text, "\r\n")) ?: [];
    }

    /**
     * `$from` içinden `$minus` içinde karşılığı olmayan satırlar (sıra korunur, tekrarlar sayıca düşülür).
     *
     * @param  list<string>  $from
     * @param  list<string>  $minus
     * @return list<string>
     */
    private static function subtract(array $from, array $minus): array
    {
        $available = array_count_values($minus);
        $result = [];

        foreach ($from as $line) {
            if (($available[$line] ?? 0) > 0) {
                $available[$line]--;

                continue;
            }

            $result[] = $line;
        }

        return $result;
    }

    /**
     * @param  list<string>  $lines
     * @return list<string>
     */
    private static function sample(array $lines): array
    {
        return array_map(
            fn (string $line): string => mb_strlen($line) > self::MAX_LINE_LENGTH ? mb_substr($line, 0, self::MAX_LINE_LENGTH).'…' : $line,
            array_slice($lines, 0, self::MAX_SAMPLE_LINES),
        );
    }
}
