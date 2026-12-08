<?php

namespace Tests\Feature\Support;

use App\Enums\Support\AssignmentStrategy;
use App\Enums\Support\SupportNotificationEvent;
use App\Models\Support\SupportQueue;
use App\Models\Support\SupportSlaPolicy;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Support\Notifications\SupportNotifier;
use App\Services\Support\Sla\BusinessHoursProvider;
use App\Settings\GeneralSettings;
use Database\Factories\Support\SupportSlaPolicyFactory;

/** Destek testlerinin ortak kurulum yardımcıları. */
final class SupportTestHelpers
{
    /** Pazartesi-Cuma 09:00-18:00 çalışma takvimini ayarlara yazar ve destek saat dilimini sabitler. */
    public static function useOfficeWeek(string $timezone = 'Europe/Istanbul'): void
    {
        $settings = app(GeneralSettings::class);
        $settings->working_hours = collect(GeneralSettings::WEEK_DAYS)->map(fn (string $day): array => [
            'day' => $day,
            'is_open' => ! in_array($day, ['saturday', 'sunday'], true),
            'opens_at' => '09:00',
            'closes_at' => '18:00',
        ])->all();
        $settings->save();

        config(['support.timezone' => $timezone]);
        app()->forgetInstance(BusinessHoursProvider::class);
    }

    /** Varsayılan SLA politikası (dört önceliğin hedefleri) ve ona bağlı varsayılan kuyruk. */
    public static function defaultQueue(bool $businessHours = true, ?AssignmentStrategy $strategy = null): SupportQueue
    {
        /** @var SupportSlaPolicyFactory $factory */
        $factory = SupportSlaPolicy::factory()->default()->withTargets([
            'low' => [480, 4320],
            'normal' => [240, 2880],
            'high' => [120, 1440],
            'urgent' => [60, 480],
        ]);

        $policy = $businessHours ? $factory->create() : $factory->calendarTime()->create();

        $queue = SupportQueue::factory()->default()->create(['sla_policy_id' => $policy->getKey()]);

        if ($strategy !== null) {
            $queue->forceFill(['assignment_strategy' => $strategy])->save();
        }

        return $queue;
    }

    /** Kuyruğa etkin, `tickets.update` izinli bir Destek ajanı ekler. */
    public static function agentIn(SupportQueue $queue, bool $available = true, ?int $maxOpen = null): User
    {
        $agent = User::factory()->support()->create();
        $queue->members()->attach($agent->getKey(), ['is_available' => $available, 'max_open_tickets' => $maxOpen]);

        return $agent;
    }

    /** Bildirimleri kaydeden sahte bildirici bağlar; olayların listesini döndürür. */
    public static function recordNotifications(): object
    {
        $recorder = new class implements SupportNotifier
        {
            /** @var list<array{0: SupportNotificationEvent, 1: int, 2: array<string, mixed>}> */
            public array $events = [];

            public function notify(SupportNotificationEvent $event, Ticket $ticket, array $context = []): void
            {
                $this->events[] = [$event, $ticket->getKey(), $context];
            }

            public function has(SupportNotificationEvent $event): bool
            {
                return collect($this->events)->contains(fn (array $entry): bool => $entry[0] === $event);
            }

            public function count(SupportNotificationEvent $event): int
            {
                return collect($this->events)->filter(fn (array $entry): bool => $entry[0] === $event)->count();
            }
        };

        app()->instance(SupportNotifier::class, $recorder);

        return $recorder;
    }
}
