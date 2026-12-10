<?php

namespace App\Services\Support;

use App\Auth\Permission;
use App\Enums\Support\AssignmentStrategy;
use App\Enums\Support\TicketStatus;
use App\Models\Support\SupportQueue;
use App\Models\Support\SupportQueueMember;
use App\Models\Support\Ticket;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Kuyruk stratejisiyle (manuel / sırayla / en az açık talep) atanacak ajanı seçer.
 *
 * Uygun üye: kuyrukta, müsait (`is_available`), etkin, `tickets.update` iznine sahip ve `max_open_tickets` altında.
 * Seçim kuyruk satırı kilitliyken yapılır; eşzamanlı iki talep aynı üyeye "ilk sıra" olarak düşmez.
 * Servis hiçbir şey kaydetmez; seçilen kullanıcıyı döndürür ve üyenin `last_assigned_at` değerini günceller.
 */
class AssignmentEngine
{
    /** Kuyruğun stratejisine göre bir ajan seçer; manuel stratejide veya uygun üye yoksa null. */
    public function pick(Ticket $ticket): ?User
    {
        return DB::transaction(function () use ($ticket): ?User {
            $queue = SupportQueue::query()->whereKey($ticket->queue_id)->lockForUpdate()->first();

            if ($queue === null || $queue->assignment_strategy === AssignmentStrategy::Manual) {
                return null;
            }

            $eligible = $this->eligibleMembers($queue);

            $picked = $queue->assignment_strategy === AssignmentStrategy::RoundRobin
                ? $eligible->sortBy([['lastAssignedAt', 'asc'], ['userId', 'asc']])->first()
                : $eligible->sortBy([['openCount', 'asc'], ['lastAssignedAt', 'asc'], ['userId', 'asc']])->first();

            if ($picked === null) {
                return null;
            }

            SupportQueueMember::query()
                ->where('queue_id', $queue->getKey())
                ->where('user_id', $picked->userId)
                ->update(['last_assigned_at' => now()]);

            return $picked->user;
        });
    }

    /**
     * Kuyruğun uygun üyeleri (müsait, etkin, izinli, kapasitesi dolmamış).
     *
     * @return Collection<int, EligibleMember>
     */
    public function eligibleMembers(SupportQueue $queue): Collection
    {
        $members = SupportQueueMember::query()
            ->where('queue_id', $queue->getKey())
            ->where('is_available', true)
            ->with('user')
            ->get()
            ->filter(fn (SupportQueueMember $member): bool => $member->user !== null
                && $member->user->is_active
                && ! $member->user->trashed()
                && $member->user->hasPermission(Permission::TicketsUpdate));

        $openCounts = Ticket::query()
            ->whereIn('assignee_id', $members->pluck('user_id')->all())
            ->whereIn('status', TicketStatus::openValues())
            ->selectRaw('assignee_id, count(*) as aggregate')
            ->groupBy('assignee_id')
            ->pluck('aggregate', 'assignee_id');

        return $members
            ->map(fn (SupportQueueMember $member): EligibleMember => new EligibleMember(
                $member->user,
                $member->user_id,
                (int) ($openCounts[$member->user_id] ?? 0),
                $member->last_assigned_at?->getTimestamp() ?? 0,
                $member->max_open_tickets,
            ))
            ->filter(fn (EligibleMember $member): bool => $member->hasCapacity())
            ->values();
    }
}
