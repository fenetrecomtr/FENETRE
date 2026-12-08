<?php

namespace App\Filament\Resources\Monitoring\Support;

use App\Models\Monitoring\IncidentUpdate;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\Monitoring\StateChange;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Bir olayın birleşik akışı: izleyicinin durum değişimleri (olay süresince) ile yöneticilerin yazdığı güncellemeler,
 * zamana göre eskiden yeniye sıralı. Yalnızca okur.
 */
final class IncidentTimeline
{
    /**
     * @return Collection<int, array{at: CarbonImmutable, type: string, title: string, body: ?string, author: ?string, state: ?string}>
     */
    public static function for(MonitoringIncident $incident): Collection
    {
        $end = $incident->resolved_at ?? CarbonImmutable::now();

        $states = StateChange::query()
            ->where('monitor_id', $incident->monitor_id)
            ->where('changed_at', '>=', $incident->started_at)
            ->where('changed_at', '<=', $end)
            ->get()
            ->map(fn (StateChange $change): array => [
                'at' => $change->changed_at,
                'type' => 'state',
                'title' => ($change->from_state?->getLabel() ?? '—').' → '.$change->to_state->getLabel(),
                'body' => trans('monitoring.reasons.'.$change->reason->value),
                'author' => null,
                'state' => $change->to_state->value,
            ]);

        $updates = $incident->updates()->with('author')->get()
            ->map(fn (IncidentUpdate $update): array => [
                'at' => CarbonImmutable::parse($update->created_at),
                'type' => 'update',
                'title' => $update->kind->getLabel(),
                'body' => $update->getTranslation('body', app()->getLocale()) ?: null,
                'author' => $update->author?->name,
                'state' => null,
            ]);

        /** @var Collection<int, array{at: CarbonImmutable, type: string, title: string, body: ?string, author: ?string, state: ?string}> $merged */
        $merged = $states->concat($updates)->sortBy(fn (array $entry): int => $entry['at']->getTimestamp())->values();

        return $merged;
    }
}
