<?php

namespace App\Http\Controllers\Ops;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * İçerik Güvenliği Politikası ihlal raporlarının alıcısı (`POST /csp-report`).
 *
 * Tarayıcılar raporu kimlik doğrulamasız ve çerezsiz gönderir; bu yüzden uç oturumsuz, hız sınırlı ve gövde boyutu
 * sınırlıdır (8 KB). Rapordan yalnız tanı için gereken alanlar alınır, adreslerin sorgu dizgisi (jeton içerebilir)
 * atılır ve sonuç `security` günlüğüne yazılır. Yanıt her zaman gövdesiz 204'tür: uç, geçerli/geçersiz ayrımını sızdırmaz.
 */
final class CspReportController
{
    /** En büyük kabul edilen gövde (bayt). */
    private const MAX_BYTES = 8192;

    /** Rapordan günlüğe alınan alanlar. */
    private const FIELDS = ['document-uri', 'blocked-uri', 'violated-directive', 'effective-directive', 'disposition', 'status-code', 'source-file', 'line-number'];

    /** Yeni Reporting API'nin deve-tüyü karşılıkları (eski adlarla eşleşir). */
    private const REPORTING_API_NAMES = [
        'document-uri' => 'documentURL',
        'blocked-uri' => 'blockedURL',
        'violated-directive' => 'effectiveDirective',
        'effective-directive' => 'effectiveDirective',
        'disposition' => 'disposition',
        'status-code' => 'statusCode',
        'source-file' => 'sourceFile',
        'line-number' => 'lineNumber',
    ];

    public function __invoke(Request $request): Response
    {
        $body = $request->getContent();

        if (strlen($body) <= self::MAX_BYTES) {
            $report = $this->extract($body);

            if ($report !== []) {
                Log::channel('security')->warning('csp_violation', $report);
            }
        }

        return response()->noContent()->withHeaders(['Cache-Control' => 'no-store']);
    }

    /**
     * Eski (`csp-report` nesnesi) ve yeni (`application/reports+json` dizisi) biçimlerden alanları çıkarır.
     *
     * @return array<string, scalar>
     */
    private function extract(string $body): array
    {
        $decoded = json_decode($body, true);

        if (! is_array($decoded)) {
            return [];
        }

        $payload = $decoded['csp-report'] ?? $decoded[0]['body'] ?? [];

        if (! is_array($payload)) {
            return [];
        }

        $report = [];

        foreach (self::FIELDS as $field) {
            $value = $payload[$field] ?? $payload[self::REPORTING_API_NAMES[$field]] ?? null;

            if (is_scalar($value)) {
                $report[$field] = str_ends_with($field, '-uri') || $field === 'source-file'
                    ? mb_substr((string) strtok((string) $value, '?#'), 0, 300)
                    : mb_substr((string) $value, 0, 120);
            }
        }

        return $report;
    }
}
