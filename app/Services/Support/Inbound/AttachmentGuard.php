<?php

namespace App\Services\Support\Inbound;

use finfo;
use Illuminate\Support\Str;

/**
 * Gelen eklerin kabul denetimi: sayı/boyut sınırı, uzantı beyaz listesi, yürütülebilir uzantı kara listesi
 * (çift uzantı dahil), içerik türü ile uzantı uyumu ve tarayıcı kancası. İlk uygunsuzlukta ek reddedilir;
 * reddedilen ekin içeriği hiçbir diske yazılmaz.
 */
class AttachmentGuard
{
    /**
     * Uzantı => içeriğin gerçek (sezilen) MIME türü olabilecek değerler.
     * Metin türleri sezgisel olarak birbirine karışabildiğinden aynı aile içinde kabul edilir.
     */
    private const TEXT_TYPES = ['text/plain', 'text/csv', 'application/csv', 'application/json', 'text/x-log'];

    private const ZIP_TYPES = ['application/zip', 'application/x-zip-compressed'];

    private const OLE_TYPES = ['application/msword', 'application/vnd.ms-excel', 'application/vnd.ms-powerpoint', 'application/x-ole-storage', 'application/CDFV2', 'application/CDFV2-unknown', 'application/CDFV2-corrupt'];

    /** Paket biçimli uzantılar: içerikleri dizin düzeyinde denetlenir (açılmaz). */
    private const ARCHIVE_EXTENSIONS = ['zip'];

    /** Arşivde izin verilen en çok girdi, toplam açılmış boyut ve sıkıştırma oranı (zip bombası koruması). */
    private const ARCHIVE_MAX_ENTRIES = 500;

    private const ARCHIVE_MAX_UNCOMPRESSED_BYTES = 104857600;

    private const ARCHIVE_MAX_RATIO = 200;

    public function __construct(private readonly AttachmentScanner $scanner) {}

    /**
     * @param  list<InboundAttachment>  $attachments
     * @return list<array{attachment: InboundAttachment, name: string, verdict: AttachmentVerdict}>
     */
    public function inspectAll(array $attachments): array
    {
        $config = (array) config('support.inbound.attachments');
        $accepted = 0;
        $total = 0;
        $results = [];

        foreach ($attachments as $attachment) {
            $name = $this->safeName($attachment->filename);

            if ($accepted >= (int) $config['max_count']) {
                $verdict = AttachmentVerdict::rejected('too_many');
            } elseif ($total + $attachment->size() > (int) $config['max_total_bytes']) {
                $verdict = AttachmentVerdict::rejected('total_too_large');
            } else {
                $verdict = $this->inspect($attachment, $name);
            }

            if ($verdict->isAccepted()) {
                $accepted++;
                $total += $attachment->size();
            }

            $results[] = ['attachment' => $attachment, 'name' => $name, 'verdict' => $verdict];
        }

        return $results;
    }

    /** Tek ek için denetim (sayı/toplam sınırları `inspectAll` içindedir). */
    public function inspect(InboundAttachment $attachment, string $name): AttachmentVerdict
    {
        $config = (array) config('support.inbound.attachments');

        if ($attachment->size() === 0) {
            return AttachmentVerdict::rejected('empty');
        }

        if ($attachment->size() > (int) $config['max_bytes']) {
            return AttachmentVerdict::rejected('too_large');
        }

        $blocked = array_values(array_filter((array) $config['blocked_extensions'], 'is_string'));
        $segments = array_map('strtolower', explode('.', $name));
        $extension = count($segments) > 1 ? end($segments) : '';

        // Her parça denetlenir: `a.php.jpg` gibi çift uzantı da yürütülebilir sayılır.
        if (array_intersect(array_slice($segments, 1), $blocked) !== []) {
            return AttachmentVerdict::rejected('blocked_extension');
        }

        if (! in_array($extension, (array) $config['allowed_extensions'], true)) {
            return AttachmentVerdict::rejected('extension_not_allowed');
        }

        if (! $this->mimeMatches($extension, $this->detectMime($attachment->content))) {
            return AttachmentVerdict::rejected('mime_mismatch');
        }

        if (in_array($extension, self::ARCHIVE_EXTENSIONS, true) && ! $this->archiveIsSafe($attachment->content, $blocked)) {
            return AttachmentVerdict::rejected('suspicious_content');
        }

        return $this->scanner->inspect($attachment->content) === null
            ? AttachmentVerdict::accepted()
            : AttachmentVerdict::rejected('suspicious_content');
    }

    /**
     * Özgün adı korur ama güvenli kılar: yol parçaları, denetim karakterleri ve başlangıç noktaları atılır.
     * Ad tamamen boşalırsa `attachment` kullanılır.
     */
    public function safeName(string $filename): string
    {
        $name = str_replace('\\', '/', $filename);
        $name = basename($name);
        $name = preg_replace('/[\x00-\x1F\x7F<>:"|?*]+/u', '', $name) ?? $name;
        $name = ltrim(trim($name), '.');

        return $name === '' ? 'attachment' : Str::limit($name, 150, '');
    }

    private function detectMime(string $content): string
    {
        return (string) (new finfo(FILEINFO_MIME_TYPE))->buffer($content);
    }

    private function mimeMatches(string $extension, string $detected): bool
    {
        $allowed = match ($extension) {
            'jpg', 'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'bmp' => ['image/bmp', 'image/x-ms-bmp'],
            'pdf' => ['application/pdf'],
            'txt', 'log', 'csv', 'json' => self::TEXT_TYPES,
            'eml' => [...self::TEXT_TYPES, 'message/rfc822'],
            'zip', 'docx', 'xlsx', 'pptx', 'odt', 'ods' => [...self::ZIP_TYPES, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/vnd.oasis.opendocument.text', 'application/vnd.oasis.opendocument.spreadsheet'],
            'doc', 'xls', 'ppt' => self::OLE_TYPES,
            default => [],
        };

        return in_array($detected, $allowed, true);
    }

    /**
     * Zip merkez dizinini içerik açmadan okur: girdi sayısı, toplam açılmış boyut ve sıkıştırma oranı sınırlıdır;
     * girdi adlarından biri yürütülebilir uzantı taşıyorsa ya da yol dışarı kaçıyorsa (`../`) arşiv reddedilir.
     *
     * @param  list<string>  $blocked
     */
    private function archiveIsSafe(string $content, array $blocked): bool
    {
        $path = tempnam(sys_get_temp_dir(), 'zipchk');

        if ($path === false) {
            return false;
        }

        try {
            file_put_contents($path, $content);
            $zip = new \ZipArchive;

            if ($zip->open($path, \ZipArchive::RDONLY) !== true) {
                return false;
            }

            if ($zip->numFiles > self::ARCHIVE_MAX_ENTRIES) {
                $zip->close();

                return false;
            }

            $total = 0;

            for ($index = 0; $index < $zip->numFiles; $index++) {
                $stat = $zip->statIndex($index);
                $name = strtolower((string) ($stat['name'] ?? ''));
                $total += (int) ($stat['size'] ?? 0);

                if (str_contains($name, '../') || str_starts_with($name, '/') || array_intersect(array_slice(explode('.', basename($name)), 1), $blocked) !== []) {
                    $zip->close();

                    return false;
                }
            }

            $zip->close();

            return $total <= self::ARCHIVE_MAX_UNCOMPRESSED_BYTES && $total <= max(1, strlen($content)) * self::ARCHIVE_MAX_RATIO;
        } finally {
            @unlink($path);
        }
    }
}
