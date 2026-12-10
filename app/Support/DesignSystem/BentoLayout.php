<?php

namespace App\Support\DesignSystem;

/**
 * Özellik bento ızgarasının dolu kapanmasını sağlar.
 *
 * Izgara `grid-auto-flow: dense` ile 2 ve 4 sütunda dizilir. Hücre kaplamalarının toplam alanı ızgarayı tam doldurmuyorsa
 * (ör. 2x2 bir hücre ve beş tek hücre: son satırda üç boş sütun kalır) bileşen kaplamaları en az değişiklikle ayarlar:
 * hiçbir şey değişmeden kapanıyorsa olduğu gibi bırakılır; kapanmıyorsa en çok üç hücre değiştirilerek her iki sütun sayısında da
 * boşluksuz kapanan düzenler aranır ve en ucuzu (en az görsel sapma) seçilir. Boşluksuz düzen bulunamazsa editörün verdiği kaplamalar korunur.
 * Yalnız tek hücre boyutlu (hepsi `base`) düzen düz sütun ızgarasıdır; son satırı kısmi kalabilir ve editörün seçimi olduğu gibi bırakılır.
 */
final class BentoLayout
{
    /** Izgaranın kullanılan sütun sayıları (dar ekran tek sütundur ve boşluk üretmez). */
    private const COLUMNS = [2, 4];

    /** Her hücre kaplamasının [genişlik, yükseklik] ölçüsü. */
    private const AREAS = [
        'base' => [1, 1],
        'wide' => [2, 1],
        'tall' => [1, 2],
        'hero' => [2, 2],
    ];

    /**
     * Bir kaplamanın değiştirilebileceği alternatifler ve değişimin bedeli: küçük hücreyi genişletmek ucuzdur,
     * wide/tall hücreyi küçültmek pahalıdır. Öne çıkan (hero) hücre hiçbir zaman değiştirilmez: düzenin odağı editörün seçimidir.
     */
    private const ALTERNATIVES = [
        'base' => ['wide' => 1],
        'wide' => ['base' => 2],
        'tall' => ['base' => 2],
        'hero' => [],
    ];

    /** Aynı anda değiştirilebilecek en çok hücre sayısı. */
    private const MAX_CHANGES = 3;

    /**
     * Kaplamaları boşluksuz kapanacak biçimde döndürür (aynı sıra, aynı anahtarlar).
     *
     * @param  list<string>  $spans  Hücre kaplamaları (base|wide|tall|hero)
     * @return list<string>
     */
    public static function close(array $spans): array
    {
        if ($spans === [] || array_unique($spans) === ['base'] || self::isClosed($spans)) {
            return $spans;
        }

        $best = null;
        $bestCost = PHP_INT_MAX;

        foreach (self::variants($spans, self::MAX_CHANGES) as [$candidate, $cost]) {
            if ($cost < $bestCost && self::isClosed($candidate)) {
                $best = $candidate;
                $bestCost = $cost;
            }
        }

        return $best ?? $spans;
    }

    /**
     * En çok $changes hücresi değişmiş tüm düzenler ve bedelleri; değişmemiş düzen dışarıda bırakılır.
     * Aynı bedelde önce sondaki hücreleri değiştiren düzen gelir (üretim sırası bunu sağlar).
     *
     * @param  list<string>  $spans
     * @return \Generator<array{0: list<string>, 1: int}>
     */
    private static function variants(array $spans, int $changes, ?int $before = null, int $cost = 0): \Generator
    {
        $before ??= count($spans);

        if ($changes === 0) {
            return;
        }

        for ($index = $before - 1; $index >= 0; $index--) {
            foreach (self::ALTERNATIVES[$spans[$index]] as $alternative => $price) {
                $changed = $spans;
                array_splice($changed, $index, 1, [$alternative]);

                yield [$changed, $cost + $price];

                yield from self::variants($changed, $changes - 1, $index, $cost + $price);
            }
        }
    }

    /**
     * Düzen her sütun sayısında boşluksuz kapanıyor mu.
     *
     * @param  list<string>  $spans
     */
    private static function isClosed(array $spans): bool
    {
        foreach (self::COLUMNS as $columns) {
            if (! self::fillsGrid($spans, $columns)) {
                return false;
            }
        }

        return true;
    }

    /**
     * `grid-auto-flow: dense` yerleşimini benzetir ve kapladığı satırlarda boş hücre kalıp kalmadığını söyler.
     *
     * @param  list<string>  $spans
     */
    private static function fillsGrid(array $spans, int $columns): bool
    {
        $occupied = [];
        $lastRow = 0;

        foreach ($spans as $span) {
            [$width, $height] = self::AREAS[$span];
            $width = min($width, $columns);

            for ($row = 0; ; $row++) {
                for ($column = 0; $column + $width <= $columns; $column++) {
                    if (self::isFree($occupied, $row, $column, $width, $height)) {
                        self::occupy($occupied, $row, $column, $width, $height);
                        $lastRow = max($lastRow, $row + $height);

                        continue 3;
                    }
                }
            }
        }

        return count($occupied) === $lastRow * $columns;
    }

    /** @param  array<string, true>  $occupied */
    private static function isFree(array $occupied, int $row, int $column, int $width, int $height): bool
    {
        for ($y = $row; $y < $row + $height; $y++) {
            for ($x = $column; $x < $column + $width; $x++) {
                if (isset($occupied[$y.':'.$x])) {
                    return false;
                }
            }
        }

        return true;
    }

    /** @param  array<string, true>  $occupied */
    private static function occupy(array &$occupied, int $row, int $column, int $width, int $height): void
    {
        for ($y = $row; $y < $row + $height; $y++) {
            for ($x = $column; $x < $column + $width; $x++) {
                $occupied[$y.':'.$x] = true;
            }
        }
    }
}
