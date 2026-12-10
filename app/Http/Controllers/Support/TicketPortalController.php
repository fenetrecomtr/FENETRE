<?php

namespace App\Http\Controllers\Support;

use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Services\Support\Portal\AccessTokenService;
use App\Services\Support\Portal\Data\PortalPage;
use App\Services\Support\Portal\Forms\PlainFormResult;
use App\Services\Support\Portal\Forms\PortalFormRejected;
use App\Services\Support\Portal\Forms\ReplySubmission;
use App\Services\Support\Portal\PortalConfig;
use App\Services\Support\Portal\PortalConversation;
use App\Services\Support\Portal\PortalDate;
use App\Services\Support\Portal\PortalPageRenderer;
use App\Services\Support\Portal\PortalTicketStatus;
use App\Services\Support\Portal\TicketLookupService;
use App\Support\ValidationErrors;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

/**
 * Müşterinin imzalı bağlantıyla eriştiği talep sayfaları. Kimlik kanıtı bağlantıdaki jetondur (ilk istekte çereze çevrilir); jeton yalnız kendi
 * talebini açar. Geçersiz/süresi dolmuş/başkasına ait jeton ayrım gözetilmeden aynı sayfayı verir (403).
 */
class TicketPortalController
{
    /** "Taleplerimi bul" oturum çerezinin adı. */
    private const LOOKUP_COOKIE = 'support_lookup';

    public function __construct(
        private readonly AccessTokenService $tokens,
        private readonly TicketLookupService $lookups,
        private readonly PortalConfig $config,
        private readonly PortalPageRenderer $pages,
    ) {}

    /**
     * Talep sayfası. E-postadaki bağlantı `?token=` taşır; ilk istekte jeton doğrulanır ve kısa ömürlü, `HttpOnly` bir
     * çereze çevrilip adres jetonsuz hâline yönlendirilir. Böylece jeton tarayıcı geçmişinde, `Referer` başlığında
     * ve sonraki (Livewire dahil) isteklerin erişim günlüğünde bulunmaz.
     */
    public function show(Request $request, string $ticketRef): Response|RedirectResponse
    {
        $ticket = $this->findTicket($ticketRef);
        $queryToken = $this->plain($request->query('token'));

        if ($queryToken !== '') {
            return $ticket !== null && $this->tokens->verifyForTicket($queryToken, $ticket) !== null
                ? $this->exchange($request, route('support.portal.ticket', ['ticketRef' => $ticket->public_id]), $this->ticketCookie($ticket), $queryToken)
                : $this->denied($request);
        }

        $token = $ticket === null ? null : $this->sessionToken($request, $ticket);

        if ($ticket === null || $token === null) {
            return $this->denied($request);
        }

        return $this->pages->render($request, new PortalPage(
            view: 'support.pages.ticket',
            title: __('site_support_status.support.ticket.page_title', ['number' => $ticket->ticket_no]),
            data: ['ticket' => $ticket, 'token' => $token],
            breadcrumbs: [
                ['name' => __('site_support_status.support.home.title'), 'url' => route('support.portal.home')],
                ['name' => __('site_support_status.support.ticket.page_title', ['number' => $ticket->ticket_no]), 'url' => $request->url()],
            ],
        ));
    }

    /** Yanıt formunun betiksiz POST yedeği; yetki sayfayla aynı çerez jetonudur, kurallar `ReplySubmission`'dadır. */
    public function reply(Request $request, string $ticketRef, ReplySubmission $submission): Response|RedirectResponse
    {
        $ticket = $this->authorizedTicket($request, $ticketRef);

        if ($ticket === null) {
            return $this->denied($request);
        }

        $body = PlainFormInput::text($request, 'body');
        $files = PlainFormInput::files($request, 'attachments');

        try {
            $submission->ensureOpen($ticket);
            $validator = Validator::make(['body' => $body, 'attachments' => $files], $submission->rules(), [], $submission->attributes());

            if ($validator->fails()) {
                return $this->backToTicket($request, $ticket, ['body' => $body], PlainFormInput::withReattachNotice(ValidationErrors::fields($validator->errors()), $files !== []));
            }

            $rejected = $submission->send($ticket, $body, $files);
        } catch (PortalFormRejected $rejection) {
            return $this->backToTicket($request, $ticket, ['body' => $body], PlainFormInput::withReattachNotice([$rejection->field => [$rejection->getMessage()]], $files !== []));
        }

        return $this->backToTicket($request, $ticket, errors: $rejected === null ? [] : ['attachments' => [$rejected]], sent: true);
    }

    /** "Çözüldü" işaretinin betiksiz POST yedeği. */
    public function resolve(Request $request, string $ticketRef, ReplySubmission $submission): Response|RedirectResponse
    {
        $ticket = $this->authorizedTicket($request, $ticketRef);

        if ($ticket === null) {
            return $this->denied($request);
        }

        try {
            $submission->resolve($ticket);
        } catch (PortalFormRejected $rejection) {
            return $this->backToTicket($request, $ticket, errors: [$rejection->field => [$rejection->getMessage()]]);
        }

        return $this->backToTicket($request, $ticket);
    }

    /** "Taleplerimi bul" bağlantısıyla gelen e-posta sahibinin son talepleri (jeton `show` ile aynı yolla çereze çevrilir). */
    public function index(Request $request): Response|RedirectResponse
    {
        $queryToken = $this->plain($request->query('token'));

        if ($queryToken !== '') {
            return $this->tokens->verifyLookup($queryToken) !== null
                ? $this->exchange($request, route('support.portal.tickets'), self::LOOKUP_COOKIE, $queryToken)
                : $this->denied($request);
        }

        $access = $this->tokens->verifyLookup($this->plain($request->cookie(self::LOOKUP_COOKIE)));

        if ($access === null) {
            return $this->denied($request);
        }

        return $this->pages->render($request, new PortalPage(
            view: 'support.pages.tickets',
            title: __('site_support_status.support.tickets.title'),
            description: __('site_support_status.support.tickets.description', ['days' => $this->config->lookupWindowDays()]),
            data: ['tickets' => $this->rows($this->lookups->recent($access->email))],
            breadcrumbs: [
                ['name' => __('site_support_status.support.home.title'), 'url' => route('support.portal.home')],
                ['name' => __('site_support_status.support.tickets.title'), 'url' => $request->url()],
            ],
        ));
    }

    /**
     * Ek indirme: jeton ekin bulunduğu talebe erişim vermeli; anonimleştirilmiş iletinin ekleri indirilemez.
     * İndirilen dosya her zaman `attachment` olarak gider; tarayıcıda çalıştırılamaz.
     */
    public function attachment(Request $request, string $media, PortalConversation $conversation): Response
    {
        $file = $conversation->publicAttachment($media);
        $ticket = $file?->model instanceof SupportMessage ? Ticket::query()->notSpam()->find($file->model->ticket_id) : null;

        if ($ticket === null || $this->sessionToken($request, $ticket) === null) {
            abort(404);
        }

        return Storage::disk($file->disk)->download($file->getPathRelativeToRoot(), $file->file_name, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => 'sandbox',
        ]);
    }

    /**
     * Jetonu çereze yazar ve adresi jetonsuz hâle getirir (diğer sorgu parametreleri, ör. dil, korunur).
     *
     * @param  non-empty-string  $cookie
     */
    private function exchange(Request $request, string $url, string $cookie, string $token): RedirectResponse
    {
        $query = Arr::except($request->query(), ['token']);

        return redirect($query === [] ? $url : $url.'?'.http_build_query($query))->withCookie(cookie(
            $cookie,
            $token,
            (int) config('support.portal.session_minutes'),
            '/support',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        ));
    }

    /** Çerezdeki talep jetonu ya da (listeden gelindiyse) "Taleplerimi bul" jetonu; bu talebe erişim vermiyorsa null. */
    private function sessionToken(Request $request, Ticket $ticket): ?string
    {
        foreach ([$this->ticketCookie($ticket), self::LOOKUP_COOKIE] as $name) {
            $token = $this->plain($request->cookie($name));

            if ($token !== '' && $this->tokens->verifyForTicket($token, $ticket) !== null) {
                return $token;
            }
        }

        return null;
    }

    /** Çerezdeki jetonun erişim verdiği talep; yoksa null. */
    private function authorizedTicket(Request $request, string $ref): ?Ticket
    {
        $ticket = $this->findTicket($ref);

        return $ticket !== null && $this->sessionToken($request, $ticket) !== null ? $ticket : null;
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, list<string>>  $errors
     */
    private function backToTicket(Request $request, Ticket $ticket, array $values = [], array $errors = [], bool $sent = false): RedirectResponse
    {
        PlainFormResult::flash($request, PlainFormResult::replyKey($ticket->getKey()), $values, $errors, $sent);

        return redirect()->to(route('support.portal.ticket', ['ticketRef' => $ticket->public_id]).'#support-reply-title');
    }

    /** @return non-empty-string */
    private function ticketCookie(Ticket $ticket): string
    {
        return 'support_ticket_'.strtolower($ticket->public_id);
    }

    private function findTicket(string $ref): ?Ticket
    {
        return preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/i', $ref) === 1 ? Ticket::query()->notSpam()->where('public_id', $ref)->first() : null;
    }

    /**
     * Talep listesi satırları: müşteriye yalnız numara, konu, müşteri dilindeki durum ve son hareket gösterilir.
     *
     * @param  iterable<Ticket>  $tickets
     * @return list<array{number: string, subject: string, status: array{label: string, variant: string, icon: string}, updated: string, iso: string, url: string}>
     */
    private function rows(iterable $tickets): array
    {
        $rows = [];

        foreach ($tickets as $ticket) {
            $at = $ticket->last_activity_at ?? $ticket->created_at;

            $rows[] = [
                'number' => $ticket->ticket_no,
                'subject' => $ticket->subject,
                'status' => PortalTicketStatus::describe($ticket->status),
                'updated' => PortalDate::label($at),
                'iso' => PortalDate::iso($at),
                'url' => route('support.portal.ticket', ['ticketRef' => $ticket->public_id]),
            ];
        }

        return $rows;
    }

    /** Geçersiz, süresi dolmuş, iptal edilmiş ya da başkasına ait bağlantının tek yanıtı: nedeni ayırt ettirmeyen 403 sayfası. */
    private function denied(Request $request): Response
    {
        return $this->pages->render($request, new PortalPage(
            view: 'support.pages.denied',
            title: __('site_support_status.support.denied.title'),
            description: __('site_support_status.support.denied.description'),
            status: 403,
            breadcrumbs: [
                ['name' => __('site_support_status.support.home.title'), 'url' => route('support.portal.home')],
                ['name' => __('site_support_status.support.denied.title'), 'url' => $request->url()],
            ],
        ));
    }

    /** Dizi biçimli (`token[]=x`) girdi 500 yerine boş metin sayılır: yalnız metin değerler jeton olabilir. */
    private function plain(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
