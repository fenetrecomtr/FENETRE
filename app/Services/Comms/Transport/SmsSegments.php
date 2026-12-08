<?php

namespace App\Services\Comms\Transport;

/**
 * SMS uzunluk hesabı: GSM-7 mi UCS-2 mi olduğunu ve kaç parça (segment) tutacağını bulur.
 * Türkçe karakterler (ş, ğ, ı, İ ...) GSM-7 tablosunda yoktur; böyle bir metin UCS-2 olur ve parça başı 70 karakter taşır.
 */
final class SmsSegments
{
    public const GSM7 = 'gsm7';

    public const UCS2 = 'ucs2';

    /** GSM 03.38 temel tablosu (1 birim) ve genişletme tablosu (2 birim). */
    private const BASIC = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    private const EXTENDED = "^{}\\[~]|€\f";

    /** @return array{encoding: string, segments: int, length: int} */
    public static function analyze(string $text): array
    {
        $units = 0;
        $gsm = true;

        foreach (mb_str_split($text) as $character) {
            if (str_contains(self::BASIC, $character)) {
                $units++;
            } elseif (str_contains(self::EXTENDED, $character)) {
                $units += 2;
            } else {
                $gsm = false;
                break;
            }
        }

        if ($gsm) {
            return ['encoding' => self::GSM7, 'segments' => self::segments($units, 160, 153), 'length' => $units];
        }

        $length = strlen((string) mb_convert_encoding($text, 'UTF-16BE', 'UTF-8')) / 2;

        return ['encoding' => self::UCS2, 'segments' => self::segments((int) $length, 70, 67), 'length' => (int) $length];
    }

    private static function segments(int $units, int $single, int $multi): int
    {
        if ($units === 0) {
            return 0;
        }

        return $units <= $single ? 1 : (int) ceil($units / $multi);
    }
}
