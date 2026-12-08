<?php

namespace App\Services\Support\Inbound;

use App\Models\Support\Ticket;

/**
 * İş parçacığı eşleme sonucu: eşleşen talep (varsa) ya da eşleşme bulunduğu halde gönderen doğrulanamadığı için
 * reddedilen talep numarası (yeni talebe ajan notu olarak yazılır).
 */
final readonly class ThreadMatch
{
    public function __construct(
        public ?Ticket $ticket = null,
        public ?string $unverifiedTicketNo = null,
    ) {}
}
