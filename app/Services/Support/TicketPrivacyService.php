<?php

namespace App\Services\Support;

use App\Models\Support\AccessToken;
use App\Models\Support\InboundEmail;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

/**
 * KVKK/GDPR: kişisel verinin anonimleştirilmesi. Talep ve iletiler SİLİNMEZ (denetim izi); istekçinin adı, e-postası,
 * konu satırı, ileti gövdeleri, ekleri, izleyici adresleri, erişim jetonları, anket yorumları ve ham e-posta dosyaları
 * geri döndürülemez biçimde temizlenir. Talebin sayısal/durum verisi (SLA, kuyruk, zaman damgaları) raporlar için kalır.
 *
 * Yalnız KALICI durumdaki (kapalı/birleştirilmiş) talepler anonimleştirilir: açık ve çözüldü talepler müşteri yanıtı
 * ya da yeniden açma ile işleme dönebilir, anonim bir talebin yeniden açılması ise kimliksiz yazışma doğurur; önce kapatılmalıdır.
 * İşlem tekrarlanabilir (idempotent): `anonymized_at` dolu talep atlanır.
 */
class TicketPrivacyService
{
    /**
     * Bir e-posta adresine ait tüm kapalı talepleri anonimleştirir (silme/erişim talebi).
     *
     * @return array{anonymized: int, skipped_open: int}
     */
    public function anonymizeRequester(string $email, ?User $actor = null): array
    {
        $email = mb_strtolower(trim($email));
        $anonymized = 0;
        $skipped = 0;

        Ticket::query()->withTrashed()->forRequesterEmail($email)->whereNull('anonymized_at')->orderBy('id')->each(function (Ticket $ticket) use ($actor, &$anonymized, &$skipped): void {
            $this->anonymize($ticket, $actor) ? $anonymized++ : $skipped++;
        });

        // E-postaya bağlı "Taleplerimi bul" jetonları ve gelen-posta günlüğündeki gönderen adresi.
        AccessToken::query()->where('email', $email)->delete();
        InboundEmail::query()->where('from_email', $email)->update(['from_email' => 'anonymized', 'subject' => '']);

        return ['anonymized' => $anonymized, 'skipped_open' => $skipped];
    }

    /** Tek talebi anonimleştirir; kalıcı durumda olmayan (açık/çözüldü) ya da zaten anonim talepte `false` döner. */
    public function anonymize(Ticket $ticket, ?User $actor = null): bool
    {
        if ($ticket->anonymized_at !== null || ! $ticket->status->isTerminal()) {
            return false;
        }

        return DB::transaction(function () use ($ticket, $actor): bool {
            // Durum kilit altında yeniden okunur: eşzamanlı yeniden açma talebi artık kalıcı olmaktan çıkarmış olabilir.
            $locked = Ticket::query()->withTrashed()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->anonymized_at !== null || ! $locked->status->isTerminal()) {
                return false;
            }

            $ticket->setRawAttributes($locked->getAttributes(), true);

            $this->clearMessages($ticket);
            $this->clearSideRecords($ticket);

            $ticket->forceFill([
                'requester_name' => __('support.anonymized.name'),
                'requester_email' => 'anonymized-'.strtolower($ticket->public_id).'@anonymized.invalid',
                'subject' => __('support.anonymized.subject'),
                'anonymized_at' => now(),
                'version' => $ticket->version + 1,
            ])->saveQuietly();

            // Model günlüğü eski konu satırını da tutar; konu değişikliği kayıtlarından kişisel metin ayıklanır.
            $this->scrubActivity($ticket);

            TicketActivity::record($ticket, 'anonymized', $actor);

            return true;
        });
    }

    /**
     * Saklama süresini aşan kapalı talepleri anonimleştirir ve eski ham e-posta dosyalarını siler.
     *
     * @return array{anonymized: int, raw_deleted: int}
     */
    public function prune(): array
    {
        $anonymized = 0;
        $days = config('support.retention.days');

        if (is_int($days) && $days > 0) {
            Ticket::query()->withTrashed()
                ->whereNull('anonymized_at')
                ->whereIn('status', ['closed', 'merged'])
                ->where(fn ($query) => $query->where('closed_at', '<', now()->subDays($days))->orWhere(fn ($merged) => $merged->whereNull('closed_at')->where('last_activity_at', '<', now()->subDays($days))))
                ->orderBy('id')
                ->each(function (Ticket $ticket) use (&$anonymized): void {
                    $anonymized += $this->anonymize($ticket) ? 1 : 0;
                });
        }

        return ['anonymized' => $anonymized, 'raw_deleted' => $this->deleteOldRawEmails()];
    }

    /** İleti gövdeleri ve ekleri boşaltılır; ileti satırı (zaman, yön, tür) denetim izi olarak kalır. */
    private function clearMessages(Ticket $ticket): void
    {
        SupportMessage::query()->where('ticket_id', $ticket->getKey())->whereNull('redacted_at')->orderBy('id')->each(function (SupportMessage $message): void {
            $message->clearMediaCollection('attachments');
            $message->forceFill([
                'body_text' => '',
                'body_html' => null,
                'author_name' => $message->author_user_id === null ? __('support.anonymized.name') : $message->author_name,
                'author_email' => $message->author_user_id === null ? null : $message->author_email,
                'redacted_at' => now(),
            ])->save();
        });
    }

    /** İzleyici adresleri, erişim jetonları, anket yorumları ve ilgili ham e-posta dosyaları. */
    private function clearSideRecords(Ticket $ticket): void
    {
        DB::table('support_ticket_followers')->where('ticket_id', $ticket->getKey())->whereNotNull('email')->delete();
        AccessToken::query()->where('ticket_id', $ticket->getKey())->delete();
        DB::table('support_csat_responses')->where('ticket_id', $ticket->getKey())->update(['comment' => null]);

        $rows = InboundEmail::query()->where('ticket_id', $ticket->getKey())->get();

        foreach ($rows as $row) {
            if ($row->raw_path !== null) {
                Storage::disk((string) config('support.raw_disk'))->delete($row->raw_path);
            }

            $row->forceFill(['raw_path' => null, 'from_email' => 'anonymized', 'subject' => ''])->save();
        }
    }

    /** Talebin günlük kayıtlarında geçen eski/yeni konu metnini siler (olay ve zaman bilgisi kalır). */
    private function scrubActivity(Ticket $ticket): void
    {
        Activity::query()->where('subject_type', $ticket->getMorphClass())->where('subject_id', $ticket->getKey())->orderBy('id')->each(function (Activity $entry): void {
            $properties = $entry->properties->toArray();

            foreach (['attributes', 'old'] as $bag) {
                unset($properties[$bag]['subject']);
            }

            $entry->properties = collect($properties);
            $entry->saveQuietly();
        });
    }

    /** `raw_email_days` günden eski ham `.eml` dosyalarını siler; günlük satırı kalır. */
    private function deleteOldRawEmails(): int
    {
        $days = (int) config('support.retention.raw_email_days');
        $deleted = 0;

        if ($days <= 0) {
            return 0;
        }

        InboundEmail::query()->whereNotNull('raw_path')->where('received_at', '<', now()->subDays($days))->orderBy('id')->each(function (InboundEmail $row) use (&$deleted): void {
            Storage::disk((string) config('support.raw_disk'))->delete((string) $row->raw_path);
            $row->forceFill(['raw_path' => null])->save();
            $deleted++;
        });

        return $deleted;
    }
}
