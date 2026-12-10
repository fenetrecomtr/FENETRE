<?php

use App\Enums\Support\SupportNotificationEvent;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Models\Plan;
use App\Models\Support\SupportHoliday;
use App\Models\Support\SupportQueue;
use App\Models\Support\SupportSlaPolicy;
use App\Models\Support\Ticket;
use App\Services\Support\Data\MessageData;
use App\Services\Support\Sla\BusinessHoursProvider;
use App\Services\Support\Sla\SlaCalculator;
use App\Services\Support\Sla\SlaScheduler;
use App\Services\Support\Sla\SlaSweeper;
use App\Services\Support\TicketService;
use Illuminate\Support\Carbon;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    SupportTestHelpers::useOfficeWeek();
    $this->queue = SupportTestHelpers::defaultQueue();
    $this->notifications = SupportTestHelpers::recordNotifications();
    $this->agent = SupportTestHelpers::agentIn($this->queue);
    Carbon::setTestNow('2026-12-07 07:00:00'); // Pazartesi 10:00 İstanbul
});

afterEach(fn () => Carbon::setTestNow());

function slaTicket(SupportQueue $queue, array $attributes = []): Ticket
{
    $ticket = Ticket::factory()->create([
        'queue_id' => $queue->getKey(),
        'channel' => 'web_form',
        'created_at' => now(),
        ...$attributes,
    ]);
    $ticket->setRelation('queue', $queue);
    app(SlaScheduler::class)->schedule($ticket);
    $ticket->save();

    return $ticket->refresh();
}

it('selects the policy by plan, then queue, then default', function () {
    $default = $this->queue->slaPolicy;
    $queuePolicy = SupportSlaPolicy::factory()->withTargets()->create();
    $planPolicy = SupportSlaPolicy::factory()->withTargets()->create(['plan_id' => Plan::query()->create(['code' => 'pro', 'name' => ['tr' => 'Pro']])->getKey()]);

    $other = SupportQueue::factory()->create(['sla_policy_id' => $queuePolicy->getKey()]);
    $plain = SupportQueue::factory()->create();
    $scheduler = app(SlaScheduler::class);

    $viaPlan = Ticket::factory()->make(['queue_id' => $other->getKey()])->setRelation('queue', $other);

    expect($scheduler->resolvePolicy($viaPlan, $planPolicy->plan_id)->is($planPolicy))->toBeTrue()
        ->and($scheduler->resolvePolicy($viaPlan)->is($queuePolicy))->toBeTrue()
        ->and($scheduler->resolvePolicy(Ticket::factory()->make(['queue_id' => $plain->getKey()])->setRelation('queue', $plain))->is($default))->toBeTrue();
});

it('computes due dates in business hours, skipping a holiday', function () {
    SupportHoliday::query()->create(['name' => ['tr' => 'Tatil'], 'date' => '2026-12-08', 'is_recurring_yearly' => false]);
    app()->forgetInstance(BusinessHoursProvider::class);

    // Pazartesi 17:00 İstanbul, normal öncelik: ilk yanıt 240 dk = Pzt 60 dk + Salı tatil + Çarşamba 180 dk -> Çarşamba 12:00
    Carbon::setTestNow('2026-12-07 14:00:00');
    $ticket = slaTicket($this->queue);

    expect($ticket->first_response_due_at->copy()->setTimezone('Europe/Istanbul')->format('Y-m-d H:i'))->toBe('2026-12-09 12:00');
});

it('uses calendar minutes for a 24/7 policy', function () {
    $policy = SupportSlaPolicy::factory()->calendarTime()->withTargets(['normal' => [60, 120]])->create();
    $queue = SupportQueue::factory()->create(['sla_policy_id' => $policy->getKey()]);

    Carbon::setTestNow('2026-12-12 12:00:00'); // Cumartesi
    $ticket = slaTicket($queue);

    expect($ticket->first_response_due_at->format('H:i'))->toBe('13:00')
        ->and($ticket->resolution_due_at->format('H:i'))->toBe('14:00');
});

it('extends the resolution due date when a pending pause ends', function () {
    $ticket = slaTicket($this->queue);
    $due = $ticket->resolution_due_at->copy();

    app(TicketService::class)->changeStatus($ticket, TicketStatus::Pending);
    expect($ticket->sla_paused_at)->not->toBeNull();

    Carbon::setTestNow('2026-12-07 09:00:00'); // 120 dk sonra (iş saati içinde)
    app(TicketService::class)->changeStatus($ticket, TicketStatus::Open);

    expect($ticket->sla_paused_at)->toBeNull()
        ->and((int) $due->diffInMinutes($ticket->resolution_due_at, false))->toBe(120);
});

it('does not stop the clock while on hold', function () {
    $ticket = slaTicket($this->queue);

    app(TicketService::class)->changeStatus($ticket, TicketStatus::OnHold);

    expect($ticket->sla_paused_at)->toBeNull();
});

it('warns once at the configured percentage and breaches once after the due date', function () {
    $ticket = slaTicket($this->queue); // ilk yanıt 240 iş dk -> 14:00 İstanbul
    $sweeper = app(SlaSweeper::class);

    // %80'e (192 dk) henüz ulaşılmadı: 10:00 + 120 dk
    Carbon::setTestNow('2026-12-07 09:00:00');
    expect($sweeper->sweep())->toBe(['warned' => 0, 'breached' => 0]);

    // 10:00 + 200 dk -> kalan 40 dk <= %20 (48 dk)
    Carbon::setTestNow('2026-12-07 10:20:00');
    expect($sweeper->sweep()['warned'])->toBeGreaterThanOrEqual(1)
        ->and($sweeper->sweep()['warned'])->toBe(0);
    expect($this->notifications->count(SupportNotificationEvent::SlaWarning))->toBe(1);

    // Vade geçti
    Carbon::setTestNow('2026-12-07 12:00:01');
    expect($sweeper->sweep()['breached'])->toBe(1)
        ->and($sweeper->sweep()['breached'])->toBe(0);

    expect($ticket->refresh()->first_response_breached_at)->not->toBeNull()
        ->and($ticket->resolution_breached_at)->toBeNull()
        ->and($this->notifications->count(SupportNotificationEvent::SlaBreached))->toBe(1);
});

it('does not breach paused, answered or spam tickets', function () {
    $paused = slaTicket($this->queue);
    app(TicketService::class)->changeStatus($paused, TicketStatus::Pending);

    $answered = slaTicket($this->queue);
    app(TicketService::class)->reply($answered, new MessageData('Hi'), $this->agent);

    $spam = slaTicket($this->queue, ['is_spam' => true]);

    // Karşılaştırma: duraklatılmamış, yanıtlanmamış, spam olmayan talep aynı süre sonunda ihlal eder.
    $running = slaTicket($this->queue);

    Carbon::setTestNow('2026-12-21 07:00:00'); // çözüm vadesi (2880 iş dk) de dolmuş olsun
    $stats = app(SlaSweeper::class)->sweep();

    expect($running->refresh()->first_response_breached_at)->not->toBeNull()
        ->and($running->resolution_breached_at)->not->toBeNull()
        ->and($paused->refresh()->first_response_breached_at)->not->toBeNull() // ilk yanıt saati durmaz
        ->and($paused->resolution_breached_at)->toBeNull() // çözüm saati duraklatmada durur
        ->and($answered->refresh()->first_response_breached_at)->toBeNull()
        ->and($spam->refresh()->first_response_breached_at)->toBeNull()
        ->and($spam->resolution_breached_at)->toBeNull()
        // Saat başına sayım: çalışan talep 2 (ilk yanıt + çözüm), yanıtlanan 1 (çözüm), duraklatılan 1 (ilk yanıt); spam hiç.
        ->and($stats['breached'])->toBe(4);
});

it('escalates to the escalation queue on breach', function () {
    $escalation = SupportQueue::factory()->create();
    $this->queue->forceFill(['escalation_queue_id' => $escalation->getKey()])->save();
    $ticket = slaTicket($this->queue);

    Carbon::setTestNow('2026-12-07 12:00:01');
    app(SlaSweeper::class)->sweep();

    expect($ticket->refresh()->queue_id)->toBe($escalation->getKey())
        ->and($this->notifications->has(SupportNotificationEvent::TicketEscalated))->toBeTrue();
});

it('restarts the resolution clock when a ticket is reopened', function () {
    $ticket = slaTicket($this->queue);
    $originalDue = $ticket->resolution_due_at->copy();
    $service = app(TicketService::class);
    $service->resolve($ticket);

    Carbon::setTestNow('2026-12-08 07:00:00');
    $service->reopen($ticket);

    // Yeni vade, yeniden açılış anından hesaplanır; ilk vadeden sonraya düşer.
    expect($ticket->resolved_at)->toBeNull()
        ->and($ticket->resolution_due_at->gt($originalDue))->toBeTrue()
        ->and($ticket->resolution_due_at->gt(now()))->toBeTrue();
});

it('keeps the pause extension when the priority changes instead of restarting from creation', function () {
    $ticket = slaTicket($this->queue);
    $service = app(TicketService::class);
    $lowMinutes = $ticket->slaPolicy->targetFor(TicketPriority::Low)->resolution_minutes;

    $service->changeStatus($ticket, TicketStatus::Pending);
    Carbon::setTestNow('2026-12-07 09:00:00'); // 120 iş dakikası beklendi; bu sürede çözüm saati işlemedi
    $service->changeStatus($ticket, TicketStatus::Open);

    $service->changePriority($ticket, TicketPriority::Low);

    // Hiç süre harcanmadığı için yeni vade, şimdiden başlayan tam hedeftir (oluşturulma anından değil).
    $expected = app(SlaCalculator::class)->dueAt(now(), $lowMinutes, true);
    expect($ticket->resolution_due_at->equalTo($expected))->toBeTrue();
});

it('refuses to delete the default SLA policy', function () {
    $default = $this->queue->slaPolicy;

    expect($default->is_default)->toBeTrue()
        ->and(fn () => $default->delete())->toThrow(DomainException::class);
});
