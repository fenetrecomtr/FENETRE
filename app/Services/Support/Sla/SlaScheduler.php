<?php

namespace App\Services\Support\Sla;

use App\Enums\Support\TicketPriority;
use App\Models\Support\SupportSlaPolicy;
use App\Models\Support\Ticket;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Talebin SLA politikasını seçer ve vade alanlarını hesaplar. Talebi KAYDETMEZ: alanları doldurur,
 * kaydetme çağıran servise (`TicketService`) aittir.
 *
 * Politika seçimi: planına özel → kuyruk politikası → varsayılan. Yeni vade = başlangıç + yeni hedef;
 * geçmiş ihlal kayıtları silinmez.
 */
class SlaScheduler
{
    public function __construct(private readonly SlaCalculator $calculator) {}

    /** Politikayı seçer; uygun etkin politika yoksa null. */
    public function resolvePolicy(Ticket $ticket, ?int $planId = null): ?SupportSlaPolicy
    {
        $active = SupportSlaPolicy::query()->where('is_active', true)->with('targets');

        if ($planId !== null && ($policy = (clone $active)->where('plan_id', $planId)->first()) !== null) {
            return $policy;
        }

        $queuePolicyId = $ticket->queue?->sla_policy_id;

        if ($queuePolicyId !== null && ($policy = (clone $active)->whereKey($queuePolicyId)->first()) !== null) {
            return $policy;
        }

        return (clone $active)->where('is_default', true)->first();
    }

    /** Politikayı bağlar ve iki vadeyi hesaplar (yeni talep). */
    public function schedule(Ticket $ticket, ?int $planId = null): void
    {
        $policy = $this->resolvePolicy($ticket, $planId);
        $ticket->sla_policy_id = $policy?->getKey();

        $this->applyDueDates($ticket, $policy, $ticket->priority, $ticket->created_at ?? now());
    }

    /**
     * Öncelik veya kuyruk değişince vadeleri yeni hedefle yeniden hesaplar. Plana özel politika korunur;
     * aksi halde kuyruk/varsayılan politika yeniden seçilir.
     */
    public function reschedule(Ticket $ticket): void
    {
        $planId = $ticket->slaPolicy?->plan_id;
        $policy = $this->resolvePolicy($ticket, $planId) ?? $ticket->slaPolicy;
        $ticket->sla_policy_id = $policy?->getKey();
        $ticket->unsetRelation('slaPolicy');

        $this->applyDueDates($ticket, $policy, $ticket->priority, $ticket->created_at ?? now());
    }

    /** Yeniden açılan talepte çözüm sayacını `$now` anından yeniden başlatır (ihlal geçmişi korunur). */
    public function restartResolution(Ticket $ticket, CarbonInterface $now): void
    {
        $policy = $ticket->slaPolicy;
        $target = $policy?->targetFor($ticket->priority);

        $ticket->resolved_at = null;
        $ticket->resolution_warned_at = null;
        $ticket->resolution_due_at = $policy !== null && $target !== null
            ? $this->storable($this->calculator->dueAt($now, $target->resolution_minutes, $policy->use_business_hours))
            : null;
    }

    /** `pending` durumuna girişte çözüm saatini durdurur (ilk yanıt saati durmaz). */
    public function pause(Ticket $ticket, CarbonInterface $now): void
    {
        $ticket->sla_paused_at ??= $this->storable($now);
    }

    /** Duraklamadan çıkışta çözüm vadesini duraklatma süresi kadar öteler. */
    public function resume(Ticket $ticket, CarbonInterface $now): void
    {
        if ($ticket->sla_paused_at === null) {
            return;
        }

        if ($ticket->resolution_due_at !== null && $ticket->resolved_at === null) {
            $policy = $ticket->sla_policy_id !== null ? $ticket->slaPolicy : null;

            $ticket->resolution_due_at = $this->storable($this->calculator->shiftDueAfterPause(
                $ticket->resolution_due_at,
                $ticket->sla_paused_at,
                $now,
                $policy !== null && $policy->use_business_hours,
            ));
        }

        $ticket->sla_paused_at = null;
    }

    private function applyDueDates(Ticket $ticket, ?SupportSlaPolicy $policy, TicketPriority $priority, CarbonInterface $start): void
    {
        $target = $policy?->targetFor($priority);

        if ($policy === null || $target === null) {
            $ticket->first_response_due_at = null;
            $ticket->resolution_due_at = null;

            return;
        }

        if ($ticket->first_responded_at === null) {
            $ticket->first_response_due_at = $this->storable($this->calculator->dueAt($start, $target->first_response_minutes, $policy->use_business_hours));
        }

        if ($ticket->resolved_at === null) {
            $ticket->resolution_due_at = $this->storable($this->calculator->dueAt($start, $target->resolution_minutes, $policy->use_business_hours));
        }
    }

    /**
     * Model alanına yazılacak an: Eloquent tarihleri kendi saat diliminin duvar saatiyle yazar, bu yüzden
     * (iş takvimi saat diliminde üretilen) anlar uygulama saat dilimine çevrilir.
     */
    private function storable(CarbonInterface $moment): Carbon
    {
        return Carbon::instance($moment)->setTimezone((string) config('app.timezone'));
    }
}
