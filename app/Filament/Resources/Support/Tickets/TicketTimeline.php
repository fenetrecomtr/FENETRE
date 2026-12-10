<?php

namespace App\Filament\Resources\Support\Tickets;

use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Models\Support\SupportCategory;
use App\Models\Support\SupportMessage;
use App\Models\Support\SupportQueue;
use App\Models\Support\Ticket;
use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

/**
 * Talep ekranının konuşma akışı: iletiler (müşteri yanıtı, ajan yanıtı, iç not) ile sistem olaylarını
 * (durum, atama, SLA, birleştirme ...) zaman sırasında tek listede toplar. Olay metinleri etkinlik
 * günlüğünden üretilir; kişi ve kuyruk adları tek sorguda çözülür (satır başına sorgu yok).
 */
final class TicketTimeline
{
    /** Akışta gösterilen en çok olay sayısı (iletiler sınırsızdır). */
    private const EVENT_LIMIT = 200;

    /**
     * Günlükte açık olarak sunulan olaylar; diğer otomatik kayıtlar (`created`, `updated`) yalnız atama
     * değişikliği içeriyorsa gösterilir.
     */
    private const EXPLICIT_EVENTS = [
        'opened', 'erp_opened', 'status_changed', 'priority_changed', 'queue_changed', 'category_changed', 'customer_linked', 'tags_changed',
        'marked_spam', 'unmarked_spam', 'merged', 'merged_in', 'split', 'split_from', 'deleted', 'restored',
        'sla_warning', 'sla_breached',
    ];

    /**
     * @return Collection<int, array<string, mixed>> kind: 'message' (message) veya 'event' (text, actor); her ikisinde `at`
     */
    public static function for(Ticket $ticket): Collection
    {
        $messages = $ticket->messages()->with(['author', 'media'])->get();
        $activities = Activity::query()
            ->where('subject_type', $ticket->getMorphClass())
            ->where('subject_id', $ticket->getKey())
            ->with('causer')
            ->latest('id')
            ->limit(self::EVENT_LIMIT)
            ->get()
            ->reverse();

        $names = self::names($activities);

        /** @var list<array<string, mixed>> $entries */
        $entries = $messages->map(fn (SupportMessage $message): array => ['kind' => 'message', 'at' => $message->created_at ?? now(), 'message' => $message])->all();

        /** @var list<array<string, mixed>> $events */
        $events = [];

        foreach ($activities as $activity) {
            $text = self::describe($activity, $names);

            if ($text !== null) {
                $events[] = [
                    'kind' => 'event',
                    'at' => $activity->created_at ?? now(),
                    'text' => $text,
                    'actor' => $activity->causer instanceof User ? $activity->causer->name : null,
                ];
            }
        }

        return collect([...$entries, ...$events])->sortBy(fn (array $entry): int => $entry['at']->getTimestamp())->values();
    }

    /**
     * Olay metinlerinde geçen kullanıcı, kuyruk ve kategori adlarını önceden yükler.
     *
     * @param  Collection<int, Activity>  $activities
     * @return array{users: Collection<int, string>, queues: Collection<int, string>, categories: Collection<int, string>}
     */
    private static function names(Collection $activities): array
    {
        $userIds = [];
        $queueIds = [];
        $categoryIds = [];

        foreach ($activities as $activity) {
            $changes = collect($activity->attribute_changes)->toArray();
            $userIds[] = $changes['attributes']['assignee_id'] ?? null;
            $userIds[] = $changes['old']['assignee_id'] ?? null;

            if ($activity->event === 'category_changed') {
                $categoryIds[] = $activity->properties->get('to');

                continue;
            }

            $queueIds[] = $activity->properties->get('from');
            $queueIds[] = $activity->properties->get('to');
        }

        return [
            'users' => User::query()->whereKey(array_filter($userIds))->pluck('name', 'id'),
            'queues' => SupportQueue::query()->whereKey(array_filter($queueIds, 'is_numeric'))->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name]),
            // Silinmiş kategori de geçmiş kayıtta adıyla görünür.
            'categories' => SupportCategory::query()->withTrashed()->whereKey(array_filter($categoryIds, 'is_numeric'))->get()->mapWithKeys(fn ($model): array => [$model->getKey() => (string) $model->name]),
        ];
    }

    /** @param  array{users: Collection<int, string>, queues: Collection<int, string>, categories: Collection<int, string>}  $names */
    private static function describe(Activity $activity, array $names): ?string
    {
        $event = (string) $activity->event;
        $properties = $activity->properties->toArray();

        if (in_array($event, ['created', 'updated'], true)) {
            $changes = collect($activity->attribute_changes)->toArray();

            if (! array_key_exists('assignee_id', $changes['attributes'] ?? [])) {
                return null;
            }

            $assignee = $changes['attributes']['assignee_id'];

            // Atamasız açılış "atama kaldırıldı" değildir; açılışı zaten `opened` olayı anlatır.
            if ($assignee === null && $event === 'created') {
                return null;
            }

            return $assignee === null
                ? __('support_panel.timeline.unassigned')
                : __('support_panel.timeline.assigned', ['name' => $names['users'][$assignee] ?? '—']);
        }

        if (! in_array($event, self::EXPLICIT_EVENTS, true)) {
            return null;
        }

        return match ($event) {
            'status_changed' => __('support_panel.timeline.status_changed', [
                'from' => TicketStatus::tryFrom((string) ($properties['from'] ?? ''))?->getLabel() ?? '—',
                'to' => TicketStatus::tryFrom((string) ($properties['to'] ?? ''))?->getLabel() ?? '—',
            ]),
            'priority_changed' => __('support_panel.timeline.priority_changed', [
                'from' => TicketPriority::tryFrom((string) ($properties['from'] ?? ''))?->getLabel() ?? '—',
                'to' => TicketPriority::tryFrom((string) ($properties['to'] ?? ''))?->getLabel() ?? '—',
            ]),
            'queue_changed' => __('support_panel.timeline.queue_changed', ['to' => $names['queues'][$properties['to'] ?? 0] ?? '—']),
            'category_changed' => isset($properties['to'])
                ? __('support_panel.timeline.category_changed', ['to' => $names['categories'][$properties['to']] ?? '—'])
                : __('support_panel.timeline.category_cleared'),
            'merged' => __('support_panel.timeline.merged', ['number' => $properties['into'] ?? '—']),
            'merged_in' => __('support_panel.timeline.merged_in', ['number' => $properties['from'] ?? '—']),
            'split' => __('support_panel.timeline.split', ['number' => $properties['into'] ?? '—']),
            'split_from' => __('support_panel.timeline.split_from', ['number' => $properties['from'] ?? '—']),
            'sla_warning', 'sla_breached' => __("support_panel.timeline.{$event}", ['clock' => __('support_panel.sla.'.($properties['clock'] ?? 'resolution'))]),
            default => __("support_panel.timeline.{$event}"),
        };
    }
}
