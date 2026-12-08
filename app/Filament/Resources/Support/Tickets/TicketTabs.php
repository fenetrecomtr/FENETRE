<?php

namespace App\Filament\Resources\Support\Tickets;

use App\Enums\Support\TicketStatus;
use App\Models\Support\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Talep kuyruğu görünümleri (liste sekmeleri). Her görünüm yalnız bir sorgu kapsamıdır; sayaçlar ve liste
 * aynı kapsamı kullandığı için rozet sayısı ile listelenen kayıtlar her zaman tutarlıdır.
 */
final class TicketTabs
{
    /** Sekme anahtarlarının görüntülenme sırası. */
    public const KEYS = ['mine', 'unassigned', 'open', 'sla_risk', 'waiting', 'resolved', 'closed', 'spam', 'trash'];

    /** Sayacı rozet olarak gösterilen sekmeler (diğerleri geçmiş/arşiv görünümleridir). */
    public const BADGED = ['mine', 'unassigned', 'sla_risk', 'waiting'];

    /**
     * Bir sekmenin kapsamını verilen sorguya uygular.
     *
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public static function apply(string $key, Builder $query, User $user): Builder
    {
        return match ($key) {
            'mine' => $query->open()->notSpam()->assignedTo($user),
            'unassigned' => $query->open()->notSpam()->unassigned(),
            'open' => $query->open()->notSpam(),
            'sla_risk' => $query->open()->notSpam()->where(fn (Builder $inner): Builder => $inner
                ->where(fn (Builder $risk): Builder => $risk->slaAtRisk())
                ->orWhere(fn (Builder $breached): Builder => $breached->slaBreached())),
            'waiting' => $query->whereIn('status', [TicketStatus::Pending->value, TicketStatus::OnHold->value])->notSpam(),
            'resolved' => $query->where('status', TicketStatus::Resolved->value)->notSpam(),
            'closed' => $query->where('status', TicketStatus::Closed->value)->notSpam(),
            'spam' => $query->where('is_spam', true),
            'trash' => $query->withoutGlobalScope(SoftDeletingScope::class)->onlyTrashed(),
            default => $query,
        };
    }

    /** Sekmedeki kayıt sayısı. */
    public static function count(string $key, User $user): int
    {
        return self::apply($key, Ticket::query(), $user)->count();
    }
}
