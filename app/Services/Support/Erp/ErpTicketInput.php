<?php

namespace App\Services\Support\Erp;

/** Doğrulanmış "talep aç" isteği (Form Request çıktısı). */
final readonly class ErpTicketInput
{
    /** @param array<string, mixed> $diagnostics */
    public function __construct(
        public string $subject,
        public string $message,
        public string $contactName,
        public string $contactEmail,
        public string $priority = 'normal',
        public string $type = 'question',
        public ?string $locale = null,
        public ?string $erpVersion = null,
        public array $diagnostics = [],
        public ?string $idempotencyKey = null,
    ) {}
}
