<?php

namespace App\Services\Support\Inbound;

/**
 * Yanıt iletisinden alıntılanan geçmişi keser; yalnız müşterinin yeni yazdığı kısım talebe eklenir.
 * Kesme noktası: 5 dilin "... yazdı:" kalıpları (config), "Original Message" ayraçları, `Gönderen:/From:` başlık blokları
 * ve art arda `>` alıntı satırları. Kesim her şeyi silecekse özgün metin korunur (satır arası yanıtlar kaybolmaz).
 */
class ReplyTrimmer
{
    /** Çok dilli "özgün ileti" ayraç satırları. */
    private const SEPARATOR = '/^[-_=\s]*(original message|ursprüngliche nachricht|message d\'origine|oorspronkelijk bericht|orijinal ileti|orijinal mesaj)[-_=\s]*$/iu';

    private const HEADER_FROM = '/^(from|von|de|van|gönderen)\s*:\s*\S/iu';

    private const HEADER_SENT = '/^(sent|gesendet|envoyé|verzonden|gönderilen|date|datum|tarih)\s*:/iu';

    public function trim(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = explode("\n", $text);
        $cut = $this->cutIndex($lines);

        if ($cut === null) {
            return trim($text);
        }

        $kept = trim(implode("\n", array_slice($lines, 0, $cut)));

        return $kept === '' ? trim($text) : $kept;
    }

    /** Kesilip kesilmediği (HTML gövdenin alıntı içerip içermediğine karar vermek için). */
    public function wouldTrim(string $text): bool
    {
        return $this->trim($text) !== trim(str_replace(["\r\n", "\r"], "\n", $text));
    }

    /** @param list<string> $lines */
    private function cutIndex(array $lines): ?int
    {
        $patterns = collect((array) config('support.quote_markers'))->flatten()->all();
        $count = count($lines);

        foreach ($lines as $index => $line) {
            $trimmed = trim($line);

            if ($trimmed === '') {
                continue;
            }

            if (preg_match(self::SEPARATOR, $trimmed) === 1) {
                return $index;
            }

            foreach ($patterns as $pattern) {
                if (@preg_match($pattern, $trimmed) === 1) {
                    return $index;
                }
            }

            // "Wrote:" satırı iki satıra bölünmüş olabilir: birleşik halini de dene.
            if (isset($lines[$index + 1])) {
                $joined = $trimmed.' '.trim($lines[$index + 1]);

                foreach ($patterns as $pattern) {
                    if (@preg_match($pattern, $joined) === 1) {
                        return $index;
                    }
                }
            }

            if (preg_match(self::HEADER_FROM, $trimmed) === 1 && $this->headerBlockFollows($lines, $index, $count)) {
                return $index;
            }

            if (str_starts_with($trimmed, '>') && isset($lines[$index + 1]) && str_starts_with(trim($lines[$index + 1]), '>')) {
                return $index;
            }
        }

        return null;
    }

    /** @param list<string> $lines */
    private function headerBlockFollows(array $lines, int $index, int $count): bool
    {
        for ($next = $index + 1; $next <= min($index + 4, $count - 1); $next++) {
            if (preg_match(self::HEADER_SENT, trim($lines[$next])) === 1) {
                return true;
            }
        }

        return false;
    }
}
