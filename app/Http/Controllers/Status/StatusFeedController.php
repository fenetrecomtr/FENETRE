<?php

namespace App\Http\Controllers\Status;

use App\Http\Controllers\Controller;
use App\Services\Monitoring\Status\Data\IncidentView;
use App\Services\Monitoring\Status\Data\MaintenanceView;
use App\Services\Monitoring\Status\Data\StatusSnapshot;
use App\Services\Monitoring\Status\Http\StatusResponse;
use App\Services\Monitoring\Status\StatusCache;
use App\Services\Monitoring\Status\StatusSnapshotBuilder;
use App\Support\Seo\SiteIdentity;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Makine tarafından okunan çıktılar: JSON özeti, Atom ve RSS beslemeleri. Üçü de `StatusSnapshotBuilder` verisinden
 * üretilir; bu yüzden halka açık sayfanın gizlilik sınırını aşamazlar. CORS başlığı eklenmez.
 */
final class StatusFeedController extends Controller
{
    public function __construct(
        private readonly StatusSnapshotBuilder $snapshots,
        private readonly StatusCache $cache,
        private readonly SiteIdentity $site,
    ) {}

    public function summary(Request $request): Response
    {
        $locale = $this->locale($request);

        $json = $this->cache->remember('json:'.$locale, fn (): string => (string) json_encode(
            $this->summaryPayload($this->snapshots->build($locale)),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        ));

        return StatusResponse::cacheable($request, $json, 'application/json; charset=UTF-8');
    }

    public function atom(Request $request): Response
    {
        return $this->feed($request, 'atom', 'application/atom+xml; charset=UTF-8');
    }

    public function rss(Request $request): Response
    {
        return $this->feed($request, 'rss', 'application/rss+xml; charset=UTF-8');
    }

    /** @param  'atom'|'rss'  $format */
    private function feed(Request $request, string $format, string $contentType): Response
    {
        $locale = $this->locale($request);

        $xml = $this->cache->remember("{$format}:{$locale}", function () use ($format, $locale): string {
            $snapshot = $this->snapshots->build($locale);

            return view('status.feed.'.$format, [
                'snapshot' => $snapshot,
                'site' => $this->site->name(),
                'locale' => $locale,
                'entries' => $this->entries($snapshot),
            ])->render();
        });

        return StatusResponse::cacheable($request, $xml, $contentType);
    }

    /**
     * Besleme girdileri: olaylar ve bakımlar, en yeniden eskiye.
     *
     * @return list<array{id: string, title: string, summary: string, url: string, at: CarbonImmutable}>
     */
    private function entries(StatusSnapshot $snapshot): array
    {
        $entries = [];

        foreach ([...$snapshot->activeIncidents, ...$snapshot->recentIncidents] as $incident) {
            $latest = array_first($incident->updates);
            $entries[] = [
                'id' => 'incident-'.$incident->id,
                'title' => $incident->title.' ('.$incident->stageLabel.')',
                'summary' => $latest->body ?? $incident->title,
                'url' => route('status.incident', ['incident' => $incident->id, 'lang' => $snapshot->locale]),
                'at' => $latest->at ?? $incident->resolvedAt ?? $incident->startedAt,
            ];
        }

        foreach ($snapshot->maintenance as $maintenance) {
            $entries[] = [
                'id' => 'maintenance-'.$maintenance->id.'-'.$maintenance->start->getTimestamp(),
                'title' => __('monitoring_status.maintenance.title', [], $snapshot->locale),
                'summary' => $maintenance->message,
                'url' => route('status.show', ['lang' => $snapshot->locale]),
                'at' => $maintenance->start,
            ];
        }

        usort($entries, fn (array $a, array $b): int => $b['at'] <=> $a['at']);

        return $entries;
    }

    /** @return array<string, mixed> */
    private function summaryPayload(StatusSnapshot $snapshot): array
    {
        return [
            'page' => [
                'name' => $this->site->name(),
                'url' => route('status.show', ['lang' => $snapshot->locale]),
                'updated_at' => $snapshot->generatedAt->toIso8601String(),
            ],
            'status' => [
                'indicator' => $snapshot->overall->value,
                'description' => $snapshot->overall->label(),
            ],
            'components' => collect($snapshot->groups)->flatMap(fn ($group): array => array_map(fn ($component): array => [
                'id' => $component->id,
                'name' => $component->name,
                'group' => $group->name,
                'status' => $component->status->value,
                'uptime_90d' => $component->uptime,
            ], $group->components))->values()->all(),
            'incidents' => array_map(fn (IncidentView $incident): array => [
                'id' => $incident->id,
                'title' => $incident->title,
                'status' => $incident->stage,
                'impact' => $incident->impact->value,
                'started_at' => $incident->startedAt->toIso8601String(),
                'resolved_at' => $incident->resolvedAt?->toIso8601String(),
                'updates' => array_map(fn ($update): array => [
                    'status' => $update->kind,
                    'body' => $update->body,
                    'created_at' => $update->at->toIso8601String(),
                ], $incident->updates),
            ], [...$snapshot->activeIncidents, ...$snapshot->recentIncidents]),
            'scheduled_maintenances' => array_map(fn (MaintenanceView $maintenance): array => [
                'message' => $maintenance->message,
                'starts_at' => $maintenance->start->toIso8601String(),
                'ends_at' => $maintenance->end->toIso8601String(),
                'in_progress' => $maintenance->active,
            ], $snapshot->maintenance),
        ];
    }

    private function locale(Request $request): string
    {
        return (string) $request->attributes->get('status.locale', $this->site->defaultLocale());
    }
}
