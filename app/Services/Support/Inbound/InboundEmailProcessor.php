<?php

namespace App\Services\Support\Inbound;

use App\Enums\Support\InboundOutcome;
use App\Enums\Support\TicketChannel;
use App\Models\Support\InboundEmail;
use App\Models\Support\SupportMailbox;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Services\Support\Data\MessageData;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\EmailSanitizer;
use App\Services\Support\Exceptions\SenderBlocked;
use App\Services\Support\Inbound\Exceptions\UnparsableMessage;
use App\Services\Support\Notifications\SupportAdminAlerts;
use App\Services\Support\SpamGuard;
use App\Services\Support\TicketService;
use Illuminate\Support\Str;
use Throwable;

/**
 * Gelen e-posta işleme hattı. Her ileti, sonucu ne olursa olsun `support_inbound_emails` günlüğüne bir satır bırakır.
 *
 * Sıra: boyut/ayrıştırma -> yineleme -> döngü (kendi adreslerimiz, sel) -> otomatik yanıt -> engelli gönderen ->
 * iş parçacığı eşleme -> alıntı kırpma -> bilet açma veya yanıt ekleme (TicketService) -> ekler -> CC izleyicileri
 * (yalnız kimliği doğrulanmış istekçiden).
 * Talep yazımı yalnız `TicketService` üzerinden yapılır.
 */
class InboundEmailProcessor
{
    /** CC/To adreslerinden en çok bu kadarı izleyici olarak eklenir. */
    private const MAX_FOLLOWERS = 10;

    public function __construct(
        private readonly RawMessageParser $parser,
        private readonly RawMessageStore $store,
        private readonly AutoReplyDetector $autoReplies,
        private readonly ThreadMatcher $threads,
        private readonly ReplyTrimmer $trimmer,
        private readonly AttachmentGuard $attachments,
        private readonly SystemNoteWriter $notes,
        private readonly EmailSanitizer $sanitizer,
        private readonly SpamGuard $spam,
        private readonly TicketService $tickets,
        private readonly SupportAdminAlerts $alerts,
    ) {}

    /** Ham iletiyi uçtan uca işler; hiçbir hata dışarı fırlatılmaz, başarısızlık günlüğe `failed` olarak yazılır. */
    public function process(SupportMailbox $mailbox, string $raw, int|string $sourceId = 0): InboundResult
    {
        if (strlen($raw) > (int) config('support.inbound.max_raw_bytes')) {
            return $this->fail($mailbox, $this->syntheticId('oversized', $sourceId, $raw), 'message_too_large');
        }

        try {
            $message = $this->parser->parse($raw);
        } catch (UnparsableMessage $exception) {
            return $this->fail($mailbox, $this->syntheticId('unparsable', $sourceId, $raw), $exception->getMessage());
        }

        $existing = InboundEmail::query()->where('message_id', $message->messageId)->first();

        // Başarısız satır yeniden denenebilir; diğer her sonuç için aynı ileti yinelenen sayılır.
        if ($existing !== null && $existing->outcome !== InboundOutcome::Failed) {
            return new InboundResult(InboundOutcome::Duplicate, $existing);
        }

        $rawPath = $existing !== null && $existing->raw_path !== null ? $existing->raw_path : $this->store->put($raw);

        try {
            return $this->handle($mailbox, $message, $rawPath, $existing);
        } catch (SenderBlocked) {
            return $this->record($mailbox, $message, InboundOutcome::Blocked, $rawPath, $existing);
        } catch (Throwable $exception) {
            report($exception);

            return $this->record($mailbox, $message, InboundOutcome::Failed, $rawPath, $existing, error: class_basename($exception));
        }
    }

    /**
     * Boyutu sınırı aştığı için hiç indirilmeyen iletiyi `message_too_large` olarak günlüğe yazar (gövde yok).
     * Kimlik UID + bildirilen boyuttan türetilir; aynı ileti ikinci kez yazılmaz.
     */
    public function rejectOversized(SupportMailbox $mailbox, int $uid, int $bytes): InboundResult
    {
        return $this->fail($mailbox, $this->syntheticId('oversized', $uid, (string) $bytes), 'message_too_large');
    }

    private function handle(SupportMailbox $mailbox, InboundMessage $message, string $rawPath, ?InboundEmail $existing): InboundResult
    {
        $route = $this->route($mailbox, $message);

        if ($this->isLoop($route, $message)) {
            return $this->record($route, $message, InboundOutcome::IgnoredLoop, $rawPath, $existing);
        }

        if ($this->autoReplies->isAutomatic($message)) {
            return $this->record($route, $message, InboundOutcome::IgnoredAuto, $rawPath, $existing);
        }

        if ($this->spam->isBlocked($message->fromEmail)) {
            return $this->record($route, $message, InboundOutcome::Blocked, $rawPath, $existing);
        }

        $match = $this->threads->match($message);
        [$body, $html] = $this->content($message);

        $created = $match->ticket === null;

        // İki yolda da dönen şey, ileti düşen talebe bağlı (ilk) iletidir.
        $stored = $created
            ? $this->openTicket($route, $message, $body, $html)
            : $this->tickets->receiveCustomerMessage($match->ticket, $this->messageData($message, $body, $html));
        $ticket = $stored->ticket;

        if ($created && $match->unverifiedTicketNo !== null) {
            $this->notes->write($ticket, __('support_inbound.notes.unverified_sender', ['ticket_no' => $match->unverifiedTicketNo]));
        }

        $this->storeAttachments($ticket, $stored, $message);

        // CC adresleri yalnız kimliği kanıtlanmış istekçinin iletisinden izleyici olur (başkasının adresini kuruma sokamaz).
        if ($message->senderAuthenticated() && strcasecmp($message->fromEmail, $ticket->requester_email) === 0) {
            $this->followCopies($ticket, $message);
        }

        $outcome = match (true) {
            $created && $ticket->is_spam => InboundOutcome::Spam,
            $created => InboundOutcome::TicketCreated,
            default => InboundOutcome::ReplyAdded,
        };

        return $this->record($route, $message, $outcome, $rawPath, $existing, $ticket, $stored);
    }

    /** İlk iletiyi taşıyan yeni talebi açar; dönen nesne `ticket` ilişkisi dolu ilk iletidir. */
    private function openTicket(SupportMailbox $route, InboundMessage $message, string $body, ?string $html): SupportMessage
    {
        $ticket = $this->tickets->open(new OpenTicketData(
            subject: $this->cleanSubject($message->subject),
            body: $body,
            requesterName: $message->fromName ?? (string) Str::before($message->fromEmail, '@'),
            requesterEmail: $message->fromEmail,
            channel: TicketChannel::Email,
            queueId: $route->queue_id,
            bodyHtml: $html,
            emailMessageId: $message->messageId,
            // Yalnız alıcı sunucunun hizalı kimlik doğrulamasıyla kanıtlanan gönderen müşteriye otomatik bağlanır.
            senderVerified: $message->senderAuthenticated(),
        ));

        $first = $ticket->messages()->orderBy('id')->firstOrFail();
        $first->setRelation('ticket', $ticket);

        return $first;
    }

    private function messageData(InboundMessage $message, string $body, ?string $html): MessageData
    {
        return new MessageData(
            body: $body,
            bodyHtml: $html,
            channel: TicketChannel::Email,
            authorName: $message->fromName,
            authorEmail: $message->fromEmail,
            emailMessageId: $message->messageId,
            inReplyTo: $message->inReplyTo,
            emailReferences: $message->references === [] ? null : implode(' ', array_map(fn (string $id): string => '<'.$id.'>', $message->references)),
        );
    }

    /**
     * Gövde metni ve (güvenle gösterilebiliyorsa) HTML: alıntı kırpılan iletide HTML atılır, çünkü eski geçmiş HTML'de kalırdı.
     *
     * @return array{0: string, 1: string|null}
     */
    private function content(InboundMessage $message): array
    {
        $text = trim($message->text) !== '' ? $message->text : $this->sanitizer->toPlainText((string) $message->html);
        $trimmed = $this->trimmer->trim($text);
        $html = $message->html !== null && $trimmed === trim(str_replace(["\r\n", "\r"], "\n", $text)) ? $message->html : null;

        return [$trimmed === '' ? __('support_inbound.empty_body') : $trimmed, $html];
    }

    /** İleti hangi kutu adresine geldiyse onun kuyruğuna gider (çoklu takma ad); eşleşme yoksa okunan kutu kullanılır. */
    private function route(SupportMailbox $mailbox, InboundMessage $message): SupportMailbox
    {
        $recipients = $message->recipients();

        if (in_array(strtolower($mailbox->address), $recipients, true)) {
            return $mailbox;
        }

        return SupportMailbox::query()->where('is_active', true)->whereIn('address', $recipients)->orderBy('id')->first() ?? $mailbox;
    }

    /**
     * Gönderen kendi kutu/gönderim adreslerimizden biri ya da son saatte aşırı ileti gönderdi. Sel sınırı sahte `From` ile
     * gerçek müşterinin adresini susturmak için kötüye kullanılamasın diye kimliği hizalı doğrulanan gönderende 10 kat
     * yüksektir; sınır aşıldığında yöneticilere bir kez uyarı gider.
     */
    private function isLoop(SupportMailbox $mailbox, InboundMessage $message): bool
    {
        $own = SupportMailbox::query()->withTrashed()->where('address', $message->fromEmail)->exists()
            || strcasecmp((string) config('mail.from.address'), $message->fromEmail) === 0;

        if ($own) {
            return true;
        }

        $limit = (int) config('support.inbound.flood_limit_per_hour') * ($message->senderAuthenticated() ? 10 : 1);
        $recent = InboundEmail::query()->where('from_email', $message->fromEmail)->where('created_at', '>=', now()->subHour())->count();

        if ($recent < $limit) {
            return false;
        }

        $this->alerts->inboundFlood($mailbox, $message->fromEmail);

        return true;
    }

    private function storeAttachments(Ticket $ticket, SupportMessage $target, InboundMessage $message): void
    {
        $rejected = [];

        foreach ($this->attachments->inspectAll($message->attachments) as $result) {
            if (! $result['verdict']->isAccepted()) {
                $rejected[] = __('support_inbound.notes.attachment_line', ['name' => $result['name'], 'reason' => __('support_inbound.attachment_reasons.'.$result['verdict']->rejection)]);

                continue;
            }

            try {
                $target->addMediaFromString($result['attachment']->content)
                    ->usingFileName($result['name'])
                    ->usingName(pathinfo($result['name'], PATHINFO_FILENAME))
                    ->toMediaCollection('attachments');
            } catch (Throwable $exception) {
                report($exception);
                $rejected[] = __('support_inbound.notes.attachment_line', ['name' => $result['name'], 'reason' => __('support_inbound.attachment_reasons.storage_failed')]);
            }
        }

        if ($rejected !== []) {
            $this->notes->write($ticket, __('support_inbound.notes.attachments_rejected')."\n".implode("\n", $rejected));
        }
    }

    /** `To`/`Cc` adreslerini (kendi adreslerimiz ve istekçi hariç) e-posta izleyicisi yapar. */
    private function followCopies(Ticket $ticket, InboundMessage $message): void
    {
        $own = SupportMailbox::query()->pluck('address')->map(fn (string $address): string => strtolower($address))->all();
        $own[] = strtolower((string) config('mail.from.address'));

        $copies = collect([...$message->cc, ...$message->to, $message->fromEmail])
            ->map(fn (string $address): string => strtolower($address))
            ->unique()
            ->reject(fn (string $address): bool => in_array($address, $own, true) || $address === strtolower($ticket->requester_email))
            ->take(self::MAX_FOLLOWERS);

        foreach ($copies as $address) {
            $this->tickets->addFollowerEmail($ticket, $address);
        }
    }

    /** Konudan yanıt öneklerini ve talep jetonunu ayıklar; boşsa yerelleştirilmiş varsayılan kullanılır. */
    private function cleanSubject(string $subject): string
    {
        $subject = preg_replace('/\[#?[A-Z0-9]+-\d{4}-\d{6}\]/i', '', $subject) ?? $subject;
        $subject = preg_replace('/^(\s*(re|aw|sv|fw|fwd|wg|tr|antw|ynt)\s*:\s*)+/iu', '', $subject) ?? $subject;
        $subject = trim($subject);

        return $subject === '' ? __('support_inbound.no_subject') : Str::limit($subject, 200, '');
    }

    private function syntheticId(string $kind, int|string $sourceId, string $raw): string
    {
        return $kind.'.'.hash('sha256', $sourceId.'|'.$raw).'@inbound.invalid';
    }

    /** Ayrıştırılamayan/oversize ileti için yalnız günlük satırı (gönderen bilinmeyebilir). */
    private function fail(SupportMailbox $mailbox, string $messageId, string $error): InboundResult
    {
        $row = InboundEmail::query()->where('message_id', $messageId)->first();

        if ($row !== null) {
            return new InboundResult(InboundOutcome::Duplicate, $row);
        }

        $row = new InboundEmail;
        $row->forceFill([
            'mailbox_id' => $mailbox->getKey(),
            'message_id' => $messageId,
            'from_email' => 'unknown',
            'subject' => '',
            'outcome' => InboundOutcome::Failed,
            'error' => Str::limit($error, 250, ''),
            'received_at' => now(),
            'created_at' => now(),
        ])->save();

        return new InboundResult(InboundOutcome::Failed, $row);
    }

    private function record(SupportMailbox $mailbox, InboundMessage $message, InboundOutcome $outcome, string $rawPath, ?InboundEmail $existing, ?Ticket $ticket = null, ?SupportMessage $row = null, ?string $error = null): InboundResult
    {
        $email = $existing ?? new InboundEmail;
        $email->forceFill([
            'mailbox_id' => $mailbox->getKey(),
            'message_id' => Str::limit($message->messageId, 250, ''),
            'from_email' => Str::limit($message->fromEmail, 190, ''),
            'subject' => Str::limit($message->subject, 300, ''),
            'outcome' => $outcome,
            'ticket_id' => $ticket?->getKey(),
            'message_row_id' => $row?->getKey(),
            'error' => $error,
            'raw_path' => $rawPath,
            'received_at' => $message->receivedAt,
            'created_at' => $existing !== null ? $existing->created_at : now(),
        ])->save();

        return new InboundResult($outcome, $email, $ticket);
    }
}
