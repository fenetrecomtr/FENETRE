<?php

namespace Tests\Feature\Support\Reports;

use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketStatus;
use App\Models\Support\CsatResponse;
use App\Models\Support\SupportCategory;
use App\Models\Support\SupportQueue;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Support\TicketActivity;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Support\SupportTestHelpers;

/**
 * Rapor testlerinin sabit veri seti. Gün `DAY` (geçmişte, tamamlanmış) için, elle hesaplanmış beklenen değerler:
 *
 *   Kuyruk A: T1 (açılış 09:00, ilk yanıt 09:30 vade 10:00 uygun, çözüm 12:00 vade 18:00 uygun),
 *             T2 (açılış 10:00, ilk yanıt 12:00 vade 11:00 geç, ertesi gün 09:00 çözüm, vade 08:00 geç),
 *             T5 (önceki gün 10:00 açıldı, DAY 10:00'da çözüldü)
 *   Kuyruk B: T3 (açılış 11:00, yanıtsız, ilk yanıt vadesi 12:00 geçti, çözümsüz, çözüm vadesi geçti)
 *   Spam: T4 (hiçbir sayıya girmez)
 *   Memnuniyet: A kuyruğunda 5, B kuyruğunda 3. Yeniden açılan: T1 (DAY içinde bir kez).
 */
final class ReportFixture
{
    public const DAY = '2026-11-10';

    public SupportQueue $queueA;

    public SupportQueue $queueB;

    public User $agent;

    /** @var array<string, Ticket> */
    public array $tickets = [];

    public static function build(): self
    {
        $fixture = new self;
        $fixture->queueA = SupportTestHelpers::defaultQueue();
        $fixture->queueB = SupportQueue::factory()->create();
        $fixture->agent = SupportTestHelpers::agentIn($fixture->queueA);
        $category = new SupportCategory;
        $category->forceFill(['name' => ['tr' => 'Lisans'], 'slug' => 'lisans'])->save();

        $day = fn (string $time, int $offset = 0): CarbonImmutable => CarbonImmutable::parse(self::DAY.' '.$time)->addDays($offset);

        $fixture->tickets['t1'] = $fixture->ticket($fixture->queueA, [
            'status' => TicketStatus::Resolved, 'assignee_id' => $fixture->agent->getKey(), 'category_id' => $category->getKey(), 'reopened_count' => 1,
            'created_at' => $day('09:00'), 'first_responded_at' => $day('09:30'), 'first_response_due_at' => $day('10:00'),
            'resolved_at' => $day('12:00'), 'resolution_due_at' => $day('18:00'),
        ]);
        $fixture->tickets['t2'] = $fixture->ticket($fixture->queueA, [
            'status' => TicketStatus::Resolved, 'channel' => TicketChannel::Email,
            'created_at' => $day('10:00'), 'first_responded_at' => $day('12:00'), 'first_response_due_at' => $day('11:00'),
            'resolved_at' => $day('09:00', 1), 'resolution_due_at' => $day('08:00', 1),
        ]);
        $fixture->tickets['t3'] = $fixture->ticket($fixture->queueB, [
            'status' => TicketStatus::Open,
            'created_at' => $day('11:00'), 'first_response_due_at' => $day('12:00'), 'resolution_due_at' => $day('12:00', 3),
        ]);
        $fixture->tickets['t4'] = $fixture->ticket($fixture->queueA, ['is_spam' => true, 'created_at' => $day('13:00')]);
        $fixture->tickets['t5'] = $fixture->ticket($fixture->queueA, [
            'status' => TicketStatus::Resolved, 'assignee_id' => $fixture->agent->getKey(),
            'created_at' => $day('10:00', -1), 'first_responded_at' => $day('11:00', -1), 'resolved_at' => $day('10:00'),
        ]);

        $fixture->survey($fixture->tickets['t1'], $fixture->queueA, 5, $fixture->agent);
        $fixture->survey($fixture->tickets['t3'], $fixture->queueB, 3, null);

        TicketActivity::record($fixture->tickets['t1'], 'status_changed', null, ['from' => 'resolved', 'to' => 'open']);
        Activity::query()->latest('id')->first()->forceFill(['created_at' => $day('14:00')])->save();

        return $fixture;
    }

    /** @param  array<string, mixed>  $attributes */
    private function ticket(SupportQueue $queue, array $attributes): Ticket
    {
        return Ticket::factory()->create([
            'queue_id' => $queue->getKey(),
            'requester_email' => Str::random(8).'@example.com',
            ...$attributes,
        ]);
    }

    private function survey(Ticket $ticket, SupportQueue $queue, int $rating, ?User $agent): void
    {
        (new CsatResponse)->forceFill([
            'ticket_id' => $ticket->getKey(),
            'cycle' => 1,
            'token_hash' => hash('sha256', Str::random(40)),
            'sent_at' => CarbonImmutable::parse(self::DAY.' 13:00'),
            'expires_at' => CarbonImmutable::parse(self::DAY)->addDays(30),
            'responded_at' => CarbonImmutable::parse(self::DAY.' 15:00'),
            'rating' => $rating,
            'agent_id' => $agent?->getKey(),
            'queue_id' => $queue->getKey(),
        ])->save();
    }
}
