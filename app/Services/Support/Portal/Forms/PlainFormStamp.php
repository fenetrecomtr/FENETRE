<?php

namespace App\Services\Support\Portal\Forms;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Betiksiz POST formunun değiştirilemez damgası: formun çizilme anı (doldurma süresi denetimi) ve tek seferlik gönderim kimliği
 * (çift gönderim yok). Livewire'de aynı iki değer kilitli bileşen özellikleridir.
 */
final class PlainFormStamp
{
    private const PURPOSE = 'support-form';

    public static function seal(int $renderedAt, string $submissionId = ''): string
    {
        return Crypt::encryptString((string) json_encode([self::PURPOSE, $renderedAt, $submissionId]));
    }

    /** @return array{renderedAt: int, submissionId: string}|null Damga bizim değilse null */
    public static function open(string $stamp): ?array
    {
        try {
            $values = json_decode(Crypt::decryptString($stamp), true);
        } catch (DecryptException) {
            return null;
        }

        return is_array($values) && ($values[0] ?? null) === self::PURPOSE
            ? ['renderedAt' => (int) $values[1], 'submissionId' => (string) $values[2]]
            : null;
    }
}
