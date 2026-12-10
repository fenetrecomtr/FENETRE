<?php

namespace App\Services\Support\Portal\Forms;

use App\Models\Support\Ticket;
use App\Services\Support\Portal\PortalConfig;
use App\Services\Support\Portal\PortalReplyService;
use App\Services\Support\Portal\PortalThrottle;
use Illuminate\Http\UploadedFile;

/**
 * Müşteri yanıtı ve "çözüldü" işaretinin tek kuralı (Livewire formu ve betiksiz POST yedeği). Yetki (bağlantı jetonu) çağıranda
 * denetlenir. Sıra: `ensureOpen`, doğrulama (`rules`), `send`. Kimlik kanıtı jeton olduğu için bu formda bot doğrulaması yoktur.
 */
class ReplySubmission
{
    public function __construct(
        private readonly PortalConfig $config,
        private readonly PortalThrottle $throttle,
        private readonly PortalReplyService $replies,
    ) {}

    /** @throws PortalFormRejected */
    public function ensureOpen(Ticket $ticket): void
    {
        if (! $this->replies->canReply($ticket)) {
            throw new PortalFormRejected('body', __('support_portal.ticket.read_only'));
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:'.$this->config->bodyMaxLength()],
            'attachments' => ['array', 'max:'.$this->config->maxAttachments()],
            'attachments.*' => ['file', 'max:'.$this->config->maxAttachmentKilobytes()],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['body' => __('support_portal.form.fields.body'), 'attachments' => __('support_portal.form.fields.attachments')];
    }

    /**
     * @param  list<UploadedFile>  $files
     * @param  string|null  $authorName  Verilmezse talebin istekçisi (jetonlu portal); müşteri alanı oturumdaki hesabı verir
     * @return string|null Reddedilen eklerin iletisi; hepsi kabul edildiyse null
     *
     * @throws PortalFormRejected
     */
    public function send(Ticket $ticket, string $body, array $files = [], ?string $authorName = null, ?string $authorEmail = null): ?string
    {
        if (! $this->throttle->allow('reply-ticket', (string) $ticket->getKey(), $this->config->limit('reply_per_ticket_hour'), 3600)) {
            throw new PortalFormRejected('body', __('support_portal.form.errors.rate_limited'));
        }

        $rejected = $this->replies->reply($ticket, trim($body), $files, $authorName, $authorEmail)['rejected'];

        return $rejected === [] ? null : implode(' ', array_map(
            fn (array $row): string => $row['name'].': '.__('support_inbound.attachment_reasons.'.$row['reason']),
            $rejected,
        ));
    }

    /** @throws PortalFormRejected */
    public function resolve(Ticket $ticket): void
    {
        if (! $this->replies->markResolved($ticket)) {
            throw new PortalFormRejected('body', __('support_portal.ticket.cannot_resolve'));
        }
    }
}
