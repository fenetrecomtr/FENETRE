<?php

namespace App\Services\Support\Portal\Forms;

use App\Enums\Support\TicketType;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\Support\Ticket;
use App\Services\Support\Exceptions\TicketOperationRejected;
use App\Services\Support\Portal\Data\PortalTicketInput;
use App\Services\Support\Portal\PortalConfig;
use App\Services\Support\Portal\PortalThrottle;
use App\Services\Support\Portal\PortalTicketOpener;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Müşteri alanından yeni talep açmanın tek kuralı. Genel formdan (`TicketSubmission`) farkı: gönderen oturumdaki, e-postası
 * doğrulanmış müşteri hesabıdır (ad, e-posta ve müşteri kaydı hesaptan gelir; bot doğrulaması, onay kutusu ve lisans alanı
 * yoktur). Talep yine tek yazıcı olan `TicketService` ile açılır; kuyruk, SLA, atama ve bildirim genel formla aynıdır.
 */
final class AreaTicketSubmission
{
    public function __construct(
        private readonly PortalConfig $config,
        private readonly PortalThrottle $throttle,
        private readonly PortalTicketOpener $opener,
    ) {}

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'min:3', 'max:'.$this->config->subjectMaxLength()],
            'body' => ['required', 'string', 'min:10', 'max:'.$this->config->bodyMaxLength()],
            'type' => ['required', Rule::enum(TicketType::class)],
            'attachments' => ['array', 'max:'.$this->config->maxAttachments()],
            'attachments.*' => ['file', 'max:'.$this->config->maxAttachmentKilobytes()],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return collect(['subject', 'body', 'type', 'attachments'])
            ->mapWithKeys(fn (string $field): array => [$field => __('support_portal.form.fields.'.$field)])
            ->all();
    }

    /**
     * Doğrulanmış girdiyle talebi açar.
     *
     * @param  array<string, mixed>  $data  `rules()` ile doğrulanmış alanlar
     * @param  list<UploadedFile>  $attachments
     * @return array{ticket: Ticket|null, rejected: list<string>} Açılan talep (engelli gönderim için null) ve reddedilen eklerin iletileri
     *
     * @throws PortalFormRejected
     */
    public function submit(Customer $customer, CustomerAccount $account, array $data, array $attachments, string $submissionId, string $ip): array
    {
        $email = mb_strtolower(trim($account->email));

        if (! $this->throttle->allow('contact-ip', $ip, $this->config->limit('contact_per_ip_10_minutes'), 600)
            || ! $this->throttle->allow('contact-email', $email, $this->config->limit('contact_per_email_hour'), 3600)) {
            throw new PortalFormRejected('form', __('support_portal.form.errors.rate_limited'));
        }

        try {
            $result = $this->opener->open(new PortalTicketInput(
                name: trim($account->name),
                email: $email,
                subject: trim((string) $data['subject']),
                body: trim((string) $data['body']),
                type: TicketType::from((string) $data['type']),
                locale: app()->getLocale(),
                submissionId: $submissionId,
                ip: $ip,
                attachments: $attachments,
                customerId: $customer->getKey(),
                senderVerified: true,
            ));
        } catch (TicketOperationRejected $exception) {
            // Etkin kuyruk yok (kurulum eksik): müşteriye 500 değil, anlaşılır bir hata gösterilir.
            report($exception);

            throw new PortalFormRejected('form', __('support_portal.form.errors.unavailable'));
        }

        return [
            'ticket' => $result['ticket'],
            'rejected' => array_map(
                fn (array $row): string => $row['name'].': '.__('support_inbound.attachment_reasons.'.$row['reason']),
                $result['rejected'],
            ),
        ];
    }
}
