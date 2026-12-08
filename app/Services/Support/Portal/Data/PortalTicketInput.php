<?php

namespace App\Services\Support\Portal\Data;

use App\Enums\Support\TicketType;
use App\Services\Support\Erp\ErpLicenseContext;
use Illuminate\Http\UploadedFile;

/** Genel formdan gelen, doğrulanmış talep girdisi. */
final readonly class PortalTicketInput
{
    /**
     * @param  list<UploadedFile>  $attachments
     * @param  list<int>  $suggestedEntryIds  Form doldurulurken gösterilen bilgi bankası makaleleri
     */
    public function __construct(
        public string $name,
        public string $email,
        public string $subject,
        public string $body,
        public TicketType $type,
        public string $locale,
        public string $submissionId,
        public ?string $ip = null,
        public ?string $domain = null,
        public array $attachments = [],
        public array $suggestedEntryIds = [],
        /** Formdaki lisans anahtarı + alan adı doğrulandıysa lisans bağlamı; aksi halde null. */
        public ?ErpLicenseContext $license = null,
        /** Müşteri alanından açılan talepte oturumdaki müşteri kaydı; lisans bağlamı yoksa talebin müşterisi budur. */
        public ?int $customerId = null,
        /** Gönderenin kimliği başka yolla kanıtlıdır (doğrulanmış müşteri hesabı); lisans bağlamı varsa zaten doğrulanmış sayılır. */
        public bool $senderVerified = false,
    ) {}
}
