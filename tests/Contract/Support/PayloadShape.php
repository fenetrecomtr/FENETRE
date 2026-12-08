<?php

namespace Tests\Contract\Support;

/** Cevap yükünün alan adı => tip haritası (geriye uyumluluk anlık görüntüsünün birimi). */
final class PayloadShape
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, string> Alan adına göre sıralı; tipler `string`, `int`, `bool`, `array`, `null`.
     */
    public static function of(array $payload): array
    {
        $shape = array_map(self::typeOf(...), $payload);
        ksort($shape);

        return $shape;
    }

    private static function typeOf(mixed $value): string
    {
        return match (true) {
            $value === null => 'null',
            is_bool($value) => 'bool',
            is_int($value) => 'int',
            is_string($value) => 'string',
            default => 'array',
        };
    }
}
