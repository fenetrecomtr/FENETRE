<?php

namespace App\Livewire\Support;

use App\Livewire\Support\Concerns\ManagesAttachments;
use App\Livewire\Support\Concerns\ReportsFormErrors;
use App\Models\Support\Ticket;
use App\Services\Support\Portal\AccessTokenService;
use App\Services\Support\Portal\Forms\PlainFormResult;
use App\Services\Support\Portal\Forms\PortalFormRejected;
use App\Services\Support\Portal\Forms\ReplySubmission;
use App\Services\Support\Portal\PortalConfig;
use App\Services\Support\Portal\PortalConversation;
use App\Services\Support\Portal\PortalDate;
use App\Services\Support\Portal\PortalReplyService;
use App\Services\Support\Portal\PortalTicketStatus;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Müşteri talep sayfasının canlı bölümü: konuşma (yalnız müşteriye açık yanıtlar), yanıt formu ve "çözüldü" işareti.
 * Kimlik kanıtı bağlantıdaki jetondur ve kilitli özellikte tutulur; HER eylemde veritabanından yeniden doğrulanır,
 * böylece iptal edilen ya da süresi dolan bağlantı sayfa açıkken bile işlem yapamaz.
 */
class PortalReplyForm extends Component
{
    use ManagesAttachments;
    use ReportsFormErrors;
    use WithFileUploads;

    #[Locked]
    public int $ticketId = 0;

    #[Locked]
    public string $token = '';

    public string $body = '';

    public bool $sent = false;

    public function mount(Ticket $ticket, string $token): void
    {
        $this->ticketId = $ticket->getKey();
        $this->token = $token;
        $result = PlainFormResult::take(PlainFormResult::replyKey($this->ticketId));
        $this->restorePlainResult($result);
        $this->sent = $result['sent'] ?? false;
    }

    public function reply(ReplySubmission $submission): void
    {
        // Önceki gönderimin başarı uyarısı yeni denemeye taşınmaz.
        $this->sent = false;
        $ticket = $this->authorizedTicket();

        try {
            $submission->ensureOpen($ticket);
            $this->validateSubmission($submission->rules(), $submission->attributes());
            $rejected = $submission->send($ticket, $this->body, $this->attachments);
        } catch (PortalFormRejected $rejection) {
            $this->rejectSubmission($rejection->field, $rejection->getMessage());

            return;
        }

        $this->reset('body', 'attachments');
        $this->sent = true;

        if ($rejected !== null) {
            $this->rejectSubmission('attachments', $rejected);
        }
    }

    public function markResolved(ReplySubmission $submission): void
    {
        try {
            $submission->resolve($this->authorizedTicket());
        } catch (PortalFormRejected $rejection) {
            $this->rejectSubmission($rejection->field, $rejection->getMessage());
        }
    }

    public function render(PortalConversation $conversation, PortalReplyService $replies, PortalConfig $config): View
    {
        $ticket = $this->authorizedTicket();

        return view('livewire.support.portal-reply-form', [
            'ticket' => $ticket,
            'messages' => $conversation->for($ticket),
            'status' => PortalTicketStatus::describe($ticket->status),
            'opened' => PortalDate::label($ticket->created_at),
            'updated' => PortalDate::label($ticket->last_activity_at ?? $ticket->created_at),
            'canReply' => $replies->canReply($ticket),
            'canResolve' => $replies->canMarkResolved($ticket),
            'maxAttachments' => $config->maxAttachments(),
            'attachmentRows' => $this->attachmentRows(),
            'bodyMax' => $config->bodyMaxLength(),
        ]);
    }

    /** Jetonu her seferinde doğrular; geçersizse 403 (Livewire isteği reddedilir). */
    private function authorizedTicket(): Ticket
    {
        $ticket = Ticket::query()->notSpam()->find($this->ticketId);

        abort_if($ticket === null || app(AccessTokenService::class)->verifyForTicket($this->token, $ticket) === null, 403);

        return $ticket;
    }
}
