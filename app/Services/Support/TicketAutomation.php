<?php

namespace App\Services\Support;

use App\Enums\Support\SupportNotificationEvent;
use App\Enums\Support\TicketStatus;
use App\Models\Support\Ticket;
use App\Services\Support\Notifications\SupportNotifier;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Zamana bağlı yaşam döngüsü otomasyonu: çözülmüş talebi kapatma, bekleyen talep için hatırlatma ve
 * otomatik çözme. Süreler `config('support.lifecycle')` içindedir.
 */
class TicketAutomation
{
    private const CHUNK = 200;

    public function __construct(
        private readonly TicketService $tickets,
        private readonly SupportNotifier $notifier,
    ) {}

    /** @return array{closed: int, reminded: int, resolved: int} */
    public function run(?CarbonInterface $now = null): array
    {
        $now ??= now();

        return [
            'closed' => $this->closeResolved($now),
            'reminded' => $this->remindPending($now),
            'resolved' => $this->resolveStalePending($now),
        ];
    }

    /** `resolved` durumunda N günü dolduran talepleri kapatır. */
    private function closeResolved(CarbonInterface $now): int
    {
        $days = (int) config('support.lifecycle.auto_close_resolved_days', 7);
        $count = 0;

        Ticket::query()->where('status', TicketStatus::Resolved->value)->where('resolved_at', '<=', $now->copy()->subDays($days))
            ->chunkById(self::CHUNK, function ($tickets) use (&$count): void {
                foreach ($tickets as $ticket) {
                    $this->attempt(fn () => $this->tickets->close($ticket), $count);
                }
            });

        return $count;
    }

    /**
     * Müşteri bekleyen taleplere, otomatik çözülmeden önce BİR kez hatırlatma bildirimi gönderir.
     * Tek seferlik işaret önbellekte tutulur (anahtar: talep + son ajan yanıtı); yeni ajan yanıtı yeni hatırlatma hakkı doğurur.
     */
    private function remindPending(CarbonInterface $now): int
    {
        $days = (int) config('support.lifecycle.pending_reminder_days', 3);
        $ttl = $now->copy()->addDays((int) config('support.lifecycle.pending_auto_resolve_days', 7) + 1);
        $count = 0;

        Ticket::query()->where('status', TicketStatus::Pending->value)
            ->where('last_agent_message_at', '<=', $now->copy()->subDays($days))
            ->chunkById(self::CHUNK, function ($tickets) use (&$count, $ttl): void {
                foreach ($tickets as $ticket) {
                    $marker = sprintf('support:pending-reminded:%d:%d', $ticket->getKey(), $ticket->last_agent_message_at?->getTimestamp());

                    if (Cache::add($marker, true, $ttl)) {
                        $this->notifier->notify(SupportNotificationEvent::PendingReminder, $ticket);
                        $count++;
                    }
                }
            });

        return $count;
    }

    /** Müşteri N gündür yanıt vermeyen `pending` talepleri çözülmüş yapar. */
    private function resolveStalePending(CarbonInterface $now): int
    {
        $days = (int) config('support.lifecycle.pending_auto_resolve_days', 7);
        $count = 0;

        Ticket::query()->where('status', TicketStatus::Pending->value)->where('last_activity_at', '<=', $now->copy()->subDays($days))
            ->chunkById(self::CHUNK, function ($tickets) use (&$count): void {
                foreach ($tickets as $ticket) {
                    $this->attempt(fn () => $this->tickets->resolve($ticket), $count);
                }
            });

        return $count;
    }

    /** Tek talepteki hata (geçersiz geçiş, kilit) kalan talepleri durdurmaz; hata raporlanır, sayaç artmaz. */
    private function attempt(callable $action, int &$count): void
    {
        try {
            $action();
            $count++;
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
