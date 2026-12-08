<?php

namespace App\Services\Support\Data;

use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketType;

/** Yeni talep açmak için girdi (panel, form, e-posta, ERP kanalı ortak). */
final readonly class OpenTicketData
{
    public function __construct(
        public string $subject,
        public string $body,
        public string $requesterName,
        public string $requesterEmail,
        public TicketChannel $channel,
        public TicketType $type = TicketType::Question,
        /** null: kategori varsayılanı, o da yoksa normal. */
        public ?TicketPriority $priority = null,
        public ?int $queueId = null,
        public ?int $categoryId = null,
        public ?int $customerId = null,
        public ?int $contactId = null,
        public ?int $installationId = null,
        /** Planına özel SLA için (lisans çözümlemesinden gelir). */
        public ?int $planId = null,
        public ?string $licenseStatus = null,
        public ?string $locale = null,
        public ?string $reportedVersion = null,
        public ?string $reportedDomain = null,
        public ?string $idempotencyKey = null,
        public ?string $bodyHtml = null,
        public ?string $emailMessageId = null,
        public ?string $ip = null,
        /** Kapanmış bir talebin devamı olarak açılıyorsa önceki talep. */
        public ?int $followUpOfId = null,
        /** ERP/lisanslı form kanalında doğrulanmış lisans; talebe bağlanır. */
        public ?int $licenseId = null,
        /**
         * İstekçinin kimliği kanıtlandı mı (hizalı e-posta kimlik doğrulaması, doğrulanmış lisans, taşınan takip)?
         * Ajan kaydı kanalları ve açık müşteri bağı verilen talepler her zaman doğrulanmış sayılır. Doğrulanmamış
         * istekçi e-postasından otomatik müşteri bağı kurulmaz (sahte `From` ile müşteri/VIP kuralı tetiklenemesin).
         */
        public bool $senderVerified = false,
    ) {}
}
