<?php

namespace App\Services\Support;

use App\Models\User;

/** Atamaya uygun bir kuyruk üyesi ve seçim ölçütleri. */
final readonly class EligibleMember
{
    public function __construct(
        public User $user,
        public int $userId,
        public int $openCount,
        public int $lastAssignedAt,
        public ?int $maxOpenTickets,
    ) {}

    /** Açık talep sayısı üst sınırın altında mı (sınır yoksa her zaman)? */
    public function hasCapacity(): bool
    {
        return $this->maxOpenTickets === null || $this->openCount < $this->maxOpenTickets;
    }
}
