<?php

namespace App\Services\Support\Portal;

use App\Models\Support\CsatResponse;
use App\Models\Support\Ticket;
use Illuminate\Support\Facades\DB;

/**
 * Müşteri memnuniyeti anketi: çözüm döngüsü başına tek anket, tek kullanımlık jeton (veritabanında yalnız
 * özeti), sabit ömür. Ajan ve kuyruk o anki halleriyle ankete işlenir; sonradan atama değişse de rapor bozulmaz.
 */
class CsatService
{
    public const COMMENT_MAX_LENGTH = 1000;

    public function __construct(private readonly PortalConfig $config) {}

    /**
     * Talebin geçerli çözüm döngüsü için anket açar ve HAM jetonu döndürür. Bu döngüde zaten cevaplanmış anket
     * varsa null döner; cevaplanmamış anket varsa jeton yenilenir (aynı satır, yeni bağlantı).
     */
    public function issue(Ticket $ticket): ?string
    {
        $cycle = $ticket->reopened_count + 1;
        $raw = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');

        $issued = DB::transaction(function () use ($ticket, $cycle, $raw): bool {
            $survey = CsatResponse::query()->where('ticket_id', $ticket->getKey())->where('cycle', $cycle)->lockForUpdate()->first();

            if ($survey?->responded_at !== null) {
                return false;
            }

            ($survey ?? new CsatResponse)->forceFill([
                'ticket_id' => $ticket->getKey(),
                'cycle' => $cycle,
                'token_hash' => hash('sha256', $raw),
                'sent_at' => now(),
                'expires_at' => now()->addDays($this->config->csatTtlDays()),
                'agent_id' => $ticket->assignee_id,
                'queue_id' => $ticket->queue_id,
            ])->save();

            return true;
        });

        return $issued ? $raw : null;
    }

    /** Jetona karşılık gelen anket (biçim geçersizse null); süre/cevap durumu çağıranda `state()` ile okunur. */
    public function find(?string $raw): ?CsatResponse
    {
        if ($raw === null || preg_match('/^[A-Za-z0-9_-]{64}$/', $raw) !== 1) {
            return null;
        }

        return CsatResponse::query()->with('ticket')->where('token_hash', hash('sha256', $raw))->first();
    }

    /** @return 'open'|'answered'|'expired' */
    public function state(CsatResponse $survey): string
    {
        return match (true) {
            $survey->responded_at !== null => 'answered',
            $survey->expires_at === null || now()->gte($survey->expires_at) => 'expired',
            default => 'open',
        };
    }

    /** Puanı kaydeder (1-5). Tek cevap: ikinci çağrı ve süresi dolmuş anket false döner. */
    public function submit(CsatResponse $survey, int $rating, ?string $comment): bool
    {
        if ($rating < 1 || $rating > 5) {
            return false;
        }

        return DB::transaction(function () use ($survey, $rating, $comment): bool {
            $locked = CsatResponse::query()->whereKey($survey->getKey())->lockForUpdate()->first();

            if ($locked === null || $this->state($locked) !== 'open') {
                return false;
            }

            $comment = $this->cleanComment($comment);
            $locked->forceFill(['rating' => $rating, 'comment' => $comment, 'responded_at' => now()])->save();

            return true;
        });
    }

    private function cleanComment(?string $comment): ?string
    {
        $clean = trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $comment));

        return $clean === '' ? null : mb_substr($clean, 0, self::COMMENT_MAX_LENGTH);
    }
}
