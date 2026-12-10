<?php

namespace App\Services\Support\Portal\Forms;

use App\Enums\Support\TicketType;
use App\Services\Support\Exceptions\TicketOperationRejected;
use App\Services\Support\Portal\Data\PortalTicketInput;
use App\Services\Support\Portal\PortalConfig;
use App\Services\Support\Portal\PortalLicenseLinker;
use App\Services\Support\Portal\PortalLinks;
use App\Services\Support\Portal\PortalThrottle;
use App\Services\Support\Portal\PortalTicketOpener;
use App\Services\Support\Portal\PortalTurnstile;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Genel destek talebi gönderiminin tek kuralı; Livewire formu ve betiksiz POST yedeği aynı sınıfı kullanır.
 * Sıra: tuzak alan (`isTrapped`), doğrulama (`rules`), sonra `submit` (doldurma süresi, bot doğrulaması, oran sınırı, açma).
 */
class TicketSubmission
{
    public function __construct(
        private readonly PortalConfig $config,
        private readonly PortalThrottle $throttle,
        private readonly PortalTurnstile $turnstile,
        private readonly PortalTicketOpener $opener,
        private readonly PortalLicenseLinker $licenses,
        private readonly PortalLinks $links,
    ) {}

    /** Botlar tuzak alanı doldurur: gerçek gönderim gibi karşılanır, hiçbir şey kaydedilmez. */
    public function isTrapped(string $website): bool
    {
        return $website !== '';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'subject' => ['required', 'string', 'min:3', 'max:'.$this->config->subjectMaxLength()],
            'body' => ['required', 'string', 'min:10', 'max:'.$this->config->bodyMaxLength()],
            'type' => ['required', Rule::enum(TicketType::class)],
            'domain' => ['nullable', 'string', 'max:253', 'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i'],
            'licenseKey' => ['nullable', 'string', 'max:128'],
            'consent' => ['accepted'],
            'attachments' => ['array', 'max:'.$this->config->maxAttachments()],
            'attachments.*' => ['file', 'max:'.$this->config->maxAttachmentKilobytes()],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return collect(['name', 'email', 'subject', 'body', 'type', 'domain', 'licenseKey', 'consent', 'attachments'])
            ->mapWithKeys(fn (string $field): array => [$field => __('support_portal.form.fields.'.$field)])
            ->all();
    }

    /**
     * Doğrulanmış girdiyle talebi açar.
     *
     * @param  array<string, mixed>  $data  `rules()` ile doğrulanmış alanlar
     * @param  list<UploadedFile>  $attachments
     * @param  list<int>  $suggestedEntryIds
     * @return array{url: string, rejected: list<string>} Yönlendirilecek onay adresi ve reddedilen eklerin iletileri
     *
     * @throws PortalFormRejected
     */
    public function submit(array $data, array $attachments, string $submissionId, int $renderedAt, string $turnstileToken, string $ip, array $suggestedEntryIds = []): array
    {
        if (now()->getTimestamp() - $renderedAt < $this->config->minFillSeconds()) {
            throw new PortalFormRejected('form', __('support_portal.form.errors.too_fast'));
        }

        $email = mb_strtolower(trim((string) $data['email']));

        if (! $this->turnstile->passes($turnstileToken, $ip)) {
            throw new PortalFormRejected('form', __($this->turnstile->misconfigured() ? 'support_portal.form.errors.unavailable' : 'support_portal.form.errors.verification_failed'));
        }

        if (! $this->throttle->allow('contact-ip', $ip, $this->config->limit('contact_per_ip_10_minutes'), 600)
            || ! $this->throttle->allow('contact-email', $email, $this->config->limit('contact_per_email_hour'), 3600)) {
            throw new PortalFormRejected('form', __('support_portal.form.errors.rate_limited'));
        }

        $domain = (string) ($data['domain'] ?? '');

        try {
            $result = $this->opener->open(new PortalTicketInput(
                name: trim((string) $data['name']),
                email: $email,
                subject: trim((string) $data['subject']),
                body: trim((string) $data['body']),
                type: TicketType::from((string) $data['type']),
                locale: app()->getLocale(),
                submissionId: $submissionId,
                ip: $ip,
                domain: filled($domain) ? mb_strtolower(trim($domain)) : null,
                attachments: $attachments,
                suggestedEntryIds: $suggestedEntryIds,
                license: $this->licenses->resolve($data['licenseKey'] ?? null, $data['domain'] ?? null, $ip),
            ));
        } catch (TicketOperationRejected $exception) {
            // Etkin kuyruk yok (kurulum eksik): ziyaretçiye 500 değil, anlaşılır bir hata gösterilir.
            report($exception);

            throw new PortalFormRejected('form', __('support_portal.form.errors.unavailable'));
        }

        $ticket = $result['ticket'];

        return [
            'url' => $ticket === null || $ticket->is_spam ? $this->receivedUrl() : $this->links->received($ticket),
            'rejected' => array_map(
                fn (array $row): string => $row['name'].': '.__('support_inbound.attachment_reasons.'.$row['reason']),
                $result['rejected'],
            ),
        ];
    }

    /** Talep numarası taşımayan onay adresi (tuzak alan, engelli ya da spam gönderim). */
    public function receivedUrl(): string
    {
        return route('support.portal.received');
    }
}
