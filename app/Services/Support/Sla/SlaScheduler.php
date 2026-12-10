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
 * Politika seçimi: planına özel → kuyruk politikası → varsayılan. Yeni talepte vade = başlangıç + hedef. Öncelik/kuyruk
 * değişince çözüm vadesi başlangıçtan değil kalan süreden yeniden kurulur (harcanan süre korunur): duraklama uzatması ve
 * yeniden açılma sayacı kaybolmaz. Geçmiş ihlal kayıtları silinmez.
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
        $previousPolicy = $ticket->slaPolicy;
        $previousTarget = $this->previousTarget($ticket, $previousPolicy);
        $previousDue = $ticket->resolution_due_at;
        $previousBusinessHours = $previousPolicy !== null && $previousPolicy->use_business_hours;

        $policy = $this->resolvePolicy($ticket, $previousPolicy?->plan_id) ?? $previousPolicy;
        $ticket->sla_policy_id = $policy?->getKey();
        $ticket->unsetRelation('slaPolicy');

        $this->applyDueDates($ticket, $policy, $ticket->priority, $ticket->created_at ?? now());

        if ($policy !== null && $previousTarget !== null && $previousDue !== null && $ticket->resolved_at === null) {
            $this->keepConsumedResolutionTime($ticket, $policy, $previousTarget, $previousDue, $previousBusinessHours);
        }
    }

    /** Değişiklikten ÖNCEKİ öncelik ve politikanın çözüm hedefi (dakika); bilinmiyorsa null. */
    private function previousTarget(Ticket $ticket, ?SupportSlaPolicy $previousPolicy): ?int
    {
        $original = $ticket->getOriginal('priority');
        $priority = $original instanceof TicketPriority ? $original : TicketPriority::tryFrom((string) $original);

        return $priority === null ? null : $previousPolicy?->targetFor($priority)?->resolution_minutes;
    }

    /**
     * Çözüm vadesini harcanan süreyi koruyarak yeniden kurar: harcanan = önceki hedef - önceki vadeye kalan; yeni kalan =
     * yeni hedef - harcanan. Saat, duraklamadaysa duraklama anından ilerletilmez. Hedef zaten tükenmişse mevcut (geçmiş)
     * vade korunur, böylece ihlal anı ileri kaymaz.
     */
    private function keepConsumedResolutionTime(Ticket $ticket, SupportSlaPolicy $policy, int $previousTarget, CarbonInterface $previousDue, bool $previousBusinessHours): void
    {
        $target = $policy->targetFor($ticket->priority);

        if ($target === null) {
            return;
        }

        $reference = $ticket->sla_paused_at ?? now();
        $consumed = max(0, $previousTarget - $this->calculator->remainingMinutes($reference, $previousDue, $previousBusinessHours));
        $remaining = $target->resolution_minutes - $consumed;

        $ticket->resolution_due_at = $remaining > 0
            ? $this->storable($this->calculator->dueAt($reference, $remaining, $policy->use_business_hours))
            : $this->storable($previousDue->getTimestamp() < $reference->getTimestamp() ? $previousDue : $reference);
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
