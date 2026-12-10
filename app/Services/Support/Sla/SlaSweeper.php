<?php

namespace App\Services\Support\Sla;

use App\Enums\Support\SupportNotificationEvent;
use App\Models\Support\Ticket;
use App\Services\Support\Notifications\SupportNotifier;
use App\Services\Support\TicketActivity;
use App\Services\Support\TicketService;
use Carbon\CarbonInterface;
use Throwable;

/**
 * Dakikalık SLA taraması: yaklaşan vadeler için uyarı, geçen vadeler için ihlal. Her uyarı ve ihlal bir talep için
 * BİR KEZ işaretlenir. Duraklatılmış (`pending`) talebin çözüm saati ihlal sayılmaz; ilk yanıt saati durmaz. İhlalde kuyruğun yükseltme kuyruğu
 * varsa talep oraya taşınır.
 */
class SlaSweeper
{
    private const CHUNK = 500;

    public function __construct(
        private readonly SlaCalculator $calculator,
        private readonly SupportNotifier $notifier,
        private readonly TicketService $tickets,
    ) {}

    /** @return array{warned: int, breached: int} */
    public function sweep(?CarbonInterface $now = null): array
    {
        $now ??= now();
        $stats = ['warned' => 0, 'breached' => 0];

        Ticket::query()
            ->with(['slaPolicy.targets', 'queue.escalationQueue'])
            ->open()
            ->notSpam()
            ->whereNotNull('sla_policy_id')
            ->where(function ($query): void {
                $query->where(fn ($q) => $q->whereNull('first_responded_at')->whereNotNull('first_response_due_at'))
                    ->orWhere(fn ($q) => $q->whereNull('resolved_at')->whereNotNull('resolution_due_at'));
            })
            ->chunkById(self::CHUNK, function ($tickets) use ($now, &$stats): void {
                foreach ($tickets as $ticket) {
                    // Tek talebin hatası o dakikanın taramasını durdurmaz; hata raporlanır, diğer talepler işlenir.
                    try {
                        $this->sweepTicket($ticket, $now, $stats);
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }
            });

        return $stats;
    }

    /** @param array{warned: int, breached: int} $stats */
    private function sweepTicket(Ticket $ticket, CarbonInterface $now, array &$stats): void
    {
        $policy = $ticket->slaPolicy;
        $target = $policy?->targetFor($ticket->priority);

        if ($policy === null || $target === null) {
            return;
        }

        $business = $policy->use_business_hours;
        $clocks = [
            'first_response' => [$ticket->first_responded_at, $ticket->first_response_due_at, $target->first_response_minutes],
            'resolution' => [$ticket->resolved_at, $ticket->resolution_due_at, $target->resolution_minutes],
        ];

        foreach ($clocks as $name => [$doneAt, $due, $targetMinutes]) {
            // Beklemedeyken yalnız çözüm saati durur; ilk yanıt saati işlemeye devam eder.
            $paused = $name === 'resolution' && $ticket->sla_paused_at !== null;

            if ($doneAt !== null || $due === null || $paused) {
                continue;
            }

            $breachedColumn = $name.'_breached_at';
            $warnedColumn = $name.'_warned_at';

            if ($now->greaterThan($due)) {
                if ($ticket->{$breachedColumn} === null) {
                    $this->markBreached($ticket, $name, $now);
                    $stats['breached']++;
                }

                continue;
            }

            if ($ticket->{$warnedColumn} === null && $this->calculator->isWarningDue($now, $due, $targetMinutes, $policy->warning_percent, $business)) {
                $ticket->forceFill([$warnedColumn => $now])->saveQuietly();
                TicketActivity::record($ticket, 'sla_warning', null, ['clock' => $name]);
                $this->notifier->notify(SupportNotificationEvent::SlaWarning, $ticket, ['clock' => $name]);
                $stats['warned']++;
            }
        }
    }

    private function markBreached(Ticket $ticket, string $clock, CarbonInterface $now): void
    {
        $ticket->forceFill([$clock.'_breached_at' => $now])->saveQuietly();
        TicketActivity::record($ticket, 'sla_breached', null, ['clock' => $clock]);
        $this->notifier->notify(SupportNotificationEvent::SlaBreached, $ticket, ['clock' => $clock]);

        $escalation = $ticket->queue?->escalationQueue;

        if ($escalation !== null && $escalation->is_active && ! $escalation->is($ticket->queue)) {
            $this->tickets->moveToQueue($ticket, $escalation);
            $this->notifier->notify(SupportNotificationEvent::TicketEscalated, $ticket, ['clock' => $clock]);
        }
    }
}
