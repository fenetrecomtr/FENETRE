<?php

namespace App\Http\Controllers\Billing;

use App\Enums\Support\TicketType;
use App\Http\Controllers\Billing\Requests\PortalSupportReplyRequest;
use App\Http\Controllers\Billing\Requests\PortalSupportTicketRequest;
use App\Http\Controllers\Support\PlainFormInput;
use App\Http\Responses\PortalPageRenderer;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Services\Accounts\CustomerAreaUrls;
use App\Services\Support\Portal\CustomerTickets;
use App\Services\Support\Portal\Forms\AreaTicketSubmission;
use App\Services\Support\Portal\Forms\PortalFormRejected;
use App\Services\Support\Portal\Forms\ReplySubmission;
use App\Services\Support\Portal\PortalConfig;
use App\Services\Support\Portal\PortalConversation;
use App\Services\Support\Portal\PortalDate;
use App\Services\Support\Portal\PortalReplyService;
use App\Services\Support\Portal\PortalTicketStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;

/**
 * Müşteri alanının Destek sekmesi: müşterinin kendi talepleri, yeni talep, yazışma, yanıt, "çözüldü" işareti ve ekler.
 * Kimlik kanıtı oturumdaki müşteri hesabıdır (`AuthenticateCustomer`); talepler yalnız o müşteriye aitse görünür, başkasının
 * talebi ya da eki bulunamayan ile aynı 404'ü verir. Yazma işleri genel destek portalıyla aynı servislerden geçer.
 */
final class PortalSupportController extends BillingController
{
    public function __construct(
        private readonly PortalPageRenderer $pages,
        private readonly CustomerTickets $tickets,
        private readonly AreaTicketSubmission $opening,
        private readonly ReplySubmission $replies,
        private readonly PortalReplyService $replyState,
        private readonly PortalConversation $conversation,
        private readonly PortalConfig $config,
        private readonly CustomerAreaUrls $area,
    ) {}

    public function index(Request $request): Response
    {
        return $this->pages->account($request, 'support', 'billing.portal.support', __('site_customer_area.support.title'), [
            'pages' => $this->tickets->page(CurrentCustomer::of($request), CurrentCustomer::account($request), $request->query('page')),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->pages->account($request, 'support', 'billing.portal.support-new', __('site_customer_area.support.new_title'), [
            'types' => TicketType::cases(),
            'submissionId' => (string) Str::ulid(),
            'subjectMax' => $this->config->subjectMaxLength(),
            'bodyMax' => $this->config->bodyMaxLength(),
            'maxAttachments' => $this->config->maxAttachments(),
        ], parents: [['name' => __('site_customer_area.support.title'), 'url' => $this->area->url('support')]]);
    }

    public function store(PortalSupportTicketRequest $request): RedirectResponse
    {
        try {
            $result = $this->opening->submit(
                CurrentCustomer::of($request),
                CurrentCustomer::account($request),
                $request->safe()->except(['submission', 'attachments']),
                PlainFormInput::files($request, 'attachments'),
                (string) $request->validated('submission'),
                (string) $request->ip(),
            );
        } catch (PortalFormRejected $rejection) {
            return redirect()->away($this->area->url('support-new'))->withInput($request->except(['attachments']))
                ->withErrors([$rejection->field => $rejection->getMessage()]);
        }

        $ticket = $result['ticket'];
        // Engelli ya da spam gönderim de başarı gibi karşılanır (engel bilgisi sızmaz); talep sayfası yoktur.
        $target = $ticket === null || $ticket->is_spam ? $this->area->url('support') : $this->area->url('support-ticket', params: ['ticket' => $ticket->public_id]);

        $back = redirect()->away($target)->with('notice', __('site_customer_area.support.flash.opened'));

        return $result['rejected'] === [] ? $back : $back->withErrors(['attachments' => implode(' ', $result['rejected'])]);
    }

    public function show(Request $request, string $ticket): Response
    {
        $ticket = $this->ticketOrFail($request, $ticket);
        $canReply = $this->replyState->canReply($ticket);

        return $this->pages->account($request, 'support', 'billing.portal.support-ticket', $ticket->subject, [
            'ticket' => $ticket,
            'messages' => $this->conversation->for(
                $ticket,
                fn (Media $media): string => $this->area->url('support-file', params: ['ticket' => $ticket->public_id, 'media' => $media->uuid]),
            ),
            'status' => PortalTicketStatus::describe($ticket->status),
            'opened' => PortalDate::label($ticket->created_at),
            'updated' => PortalDate::label($ticket->last_activity_at ?? $ticket->created_at),
            'canReply' => $canReply,
            'canResolve' => $this->replyState->canMarkResolved($ticket),
            'bodyMax' => $this->config->bodyMaxLength(),
            'maxAttachments' => $this->config->maxAttachments(),
        ], parents: [['name' => __('site_customer_area.support.title'), 'url' => $this->area->url('support')]]);
    }

    public function reply(PortalSupportReplyRequest $request, string $ticket): RedirectResponse
    {
        $ticket = $this->ticketOrFail($request, $ticket);
        $back = redirect()->away($this->area->url('support-ticket', params: ['ticket' => $ticket->public_id]));

        try {
            $this->replies->ensureOpen($ticket);
            // Yazar, talebin istekçisi değil oturumdaki hesaptır (aynı müşteriye bağlı başka kişilerin talepleri de görünür).
            $account = CurrentCustomer::account($request);
            $rejected = $this->replies->send($ticket, (string) $request->validated('body'), PlainFormInput::files($request, 'attachments'), $account->name, $account->email);
        } catch (PortalFormRejected $rejection) {
            return $back->withInput($request->only('body'))->withErrors([$rejection->field => $rejection->getMessage()]);
        }

        $back = $back->with('notice', __('site_support_status.support.ticket.reply.sent'));

        return $rejected === null ? $back : $back->withErrors(['attachments' => $rejected]);
    }

    public function resolve(Request $request, string $ticket): RedirectResponse
    {
        $ticket = $this->ticketOrFail($request, $ticket);
        $back = redirect()->away($this->area->url('support-ticket', params: ['ticket' => $ticket->public_id]));

        try {
            $this->replies->resolve($ticket);
        } catch (PortalFormRejected $rejection) {
            return $back->withErrors([$rejection->field => $rejection->getMessage()]);
        }

        return $back->with('notice', __('site_customer_area.support.flash.resolved'));
    }

    /**
     * Müşteriye açık bir yazışma iletisinin eki. Ek, talebin müşteriye açık (iç not olmayan, gizlilik için kaldırılmamış)
     * bir iletisine ait olmalıdır; dosya her zaman indirme olarak gider, tarayıcıda çalıştırılamaz.
     */
    public function attachment(Request $request, string $ticket, string $media): Response
    {
        $ticket = $this->ticketOrFail($request, $ticket);
        $file = $this->conversation->publicAttachment($media);

        abort_if($file === null || ! $file->model instanceof SupportMessage || $file->model->ticket_id !== $ticket->getKey(), 404);

        return Storage::disk($file->disk)->download($file->getPathRelativeToRoot(), $file->file_name, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => 'sandbox',
        ]);
    }

    private function ticketOrFail(Request $request, string $publicId): Ticket
    {
        return $this->tickets->find(CurrentCustomer::of($request), CurrentCustomer::account($request), $publicId) ?? abort(404);
    }
}
