<?php

namespace App\Services\Ops\Logs;

use App\Support\Ops\ExceptionContextSanitizer;

/**
 * Panelde gösterilecek günlük satırlarını okur. Yalnız izin verilen kanallar (`config('ops.logs.channels')`) okunur;
 * kanal adı dosya yoluna doğrudan eklenmez, liste dışı ad reddedilir (yol gezintisi yok). Dosyanın yalnız son
 * bölümü okunur (büyük dosya belleğe alınmaz) ve her satır gösterilmeden önce maskelenir. İndirme yoktur.
 */
final class LogReader
{
    /** Okunacak en çok bayt: yaklaşık 500 satırlık günlük kuyruğu için fazlasıyla yeterli. */
    private const TAIL_BYTES = 262144;

    /** @return list<string> İzin verilen kanal adları. */
    public function channels(): array
    {
        return array_values(array_map('strval', (array) config('ops.logs.channels')));
    }

    /**
     * Kanalın en güncel günlük dosyasının son satırları (yeniden eskiye), maskelenmiş.
     *
     * @return list<string>
     */
    public function tail(string $channel, ?int $lines = null): array
    {
        if (! in_array($channel, $this->channels(), true)) {
            return [];
        }

        $file = $this->latestFile($channel);

        if ($file === null) {
            return [];
        }

        $limit = $lines ?? (int) config('ops.logs.viewer_lines');
        $handle = fopen($file, 'rb');

        if ($handle === false) {
            return [];
        }

        $size = (int) filesize($file);
        fseek($handle, max(0, $size - self::TAIL_BYTES));
        $chunk = (string) stream_get_contents($handle);
        fclose($handle);

        $rows = preg_split('/\R/', rtrim($chunk)) ?: [];

        // Kesilen ilk satır yarımdır; dosyanın başından okunmadıysa atılır.
        if ($size > self::TAIL_BYTES && $rows !== []) {
            array_shift($rows);
        }

        return array_map(
            fn (string $row): string => ExceptionContextSanitizer::sanitize($row),
            array_reverse(array_slice($rows, -$limit)),
        );
    }

    /** `security-2026-12-03.log` gibi tarihli dosyaların en yenisi (tek dosya kanallar için `security.log`). */
    private function latestFile(string $channel): ?string
    {
        $directory = storage_path('logs');
        $files = glob($directory.'/'.$channel.'-*.log') ?: [];

        if (is_file($directory.'/'.$channel.'.log')) {
            $files[] = $directory.'/'.$channel.'.log';
        }

        sort($files);

        return $files === [] ? null : end($files);
    }
}
