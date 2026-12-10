<?php

namespace App\Services\Support\Erp;

use App\Enums\Support\MessageKind;
use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketType;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Services\Support\Data\MessageData;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\Erp\Exceptions\SupportErpException;
use App\Services\Support\Exceptions\SenderBlocked;
use App\Services\Support\Exceptions\TicketOperationRejected;
use App\Services\Support\Inbound\SystemNoteWriter;
use App\Services\Support\TicketActivity;
use App\Services\Support\TicketService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * ERP destek ucunun iş mantığı. Her işlem doğrulanmış bir lisans bağlamıyla çalışır ve YALNIZ o lisansın taleplerine
 * dokunur; başka lisansın talebi "yok" ile aynı `404` cevabını alır. Yazımlar `TicketService` üzerinden yapılır.
 */
class ErpTicketService
{
    public function __construct(
        private readonly TicketService $tickets,
        private readonly ErpRateLimiter $limiter,
        private readonly DiagnosticsFilter $diagnostics,
        private readonly SystemNoteWriter $notes,
    ) {}

    /**
     * Talep açar; aynı `idempotency_key` ile tekrar çağrı aynı talebi döndürür.
     *
     * @return array{ticket: Ticket, created: bool}
     */
    public function open(ErpLicenseContext $context, ErpTicketInput $input): array
    {
        $this->limiter->hit($context, ErpRateLimiter::NEW_TICKET);

        $idempotencyKey = $input->idempotencyKey !== null ? hash('sha256', $context->license->getKey().'|'.$input->idempotencyKey) : null;

        if ($idempotencyKey !== null && ($existing = $this->existing($context, $idempotencyKey)) !== null) {
            return ['ticket' => $existing, 'created' => false];
        }

        try {
            $ticket = $this->guarded(fn (): Ticket => DB::transaction(function () use ($context, $input, $idempotencyKey): Ticket {
                $ticket = $this->tickets->open(new OpenTicketData(
                    subject: $input->subject,
                    body: $input->message,
                    requesterName: $input->contactName,
                    requesterEmail: $input->contactEmail,
                    channel: TicketChannel::Erp,
                    type: TicketType::from($input->type),
                    priority: $this->priority($input->priority),
                    customerId: $context->license->customer_id,
                    installationId: $context->activation->installation_id,
                    planId: $context->license->plan_id,
                    licenseStatus: $context->license->status->value,
                    locale: $input->locale,
                    reportedVersion: $input->erpVersion,
                    reportedDomain: $context->activation->domain,
                    idempotencyKey: $idempotencyKey,
                    ip: $context->ip,
                    licenseId: $context->license->getKey(),
                ));

                $this->bindLicense($ticket, $context);
                $this->writeDiagnostics($ticket, $input->diagnostics);
                TicketActivity::record($ticket, 'erp_opened', null, ['license_id' => $context->license->getKey()]);

                return $ticket;
            }));
        } catch (UniqueConstraintViolationException $exception) {
            // Aynı anahtarla eşzamanlı çağrı yarışı kaybetti: kazanan işlem commit olduktan sonra, işlem DIŞINDA
            // (taze görüntüyle) yeniden okunur; dış işlemin eski anlık görüntüsü kazananı göremezdi.
            $existing = $idempotencyKey === null ? null : $this->existing($context, $idempotencyKey);

            return $existing === null ? throw $exception : ['ticket' => $existing, 'created' => false];
        }

        return ['ticket' => $ticket->refresh(), 'created' => true];
    }

    /**
     * Lisansın son talepleri (en yeni etkinlik önce); spam işaretliler listelenmez.
     *
     * @return Collection<int, Ticket>
     */
    public function recent(ErpLicenseContext $context): Collection
    {
        $this->limiter->hit($context, ErpRateLimiter::READ);

        return Ticket::query()
            ->where('license_id', $context->license->getKey())
            ->where('is_spam', false)
            ->orderByDesc('last_activity_at')->orderByDesc('id')
            ->limit((int) config('support.erp.page_size'))
            ->get();
    }

    /**
     * Talebe müşteri yanıtı ekler. Talep kapalıysa (veya yeniden açma süresi dolmuşsa) `TicketService` takip talebi açar;
     * bu durumda dönen `ticket` yeni takip talebidir ve `follow_up` true olur.
     *
     * @return array{ticket: Ticket, message: SupportMessage, follow_up: bool}
     */
    public function reply(ErpLicenseContext $context, string $publicId, string $body): array
    {
        $this->limiter->hit($context, ErpRateLimiter::REPLY);

        $ticket = $this->owned($context, $publicId);

        // Kapalı talepte takip talebi açılır; `open()` ile aynı alan istisnaları ERP hata sözleşmesine çevrilir.
        $message = $this->guarded(fn (): SupportMessage => $this->tickets->receiveCustomerMessage($ticket, new MessageData(
            body: $body,
            channel: TicketChannel::Erp,
            authorName: $ticket->requester_name,
            authorEmail: $ticket->requester_email,
        )));

        $landed = $message->ticket;
        $followUp = $landed->getKey() !== $ticket->getKey() && $landed->follow_up_of_id === $ticket->getKey();

        if ($followUp) {
            $this->bindLicense($landed, $context);
        }

        // Birleştirilmiş talepte ileti hedefe düşer; ERP'ye başka talebin kimliği/durumu sızdırılmaz.
        return ['ticket' => ($followUp ? $landed : $ticket)->refresh(), 'message' => $message, 'follow_up' => $followUp];
    }

    /**
     * Talebin müşteriye görünen iletileri (iç notlar ve sistem iletileri YOK), en eskiden yeniye sayfalı.
     *
     * @return array{ticket: Ticket, messages: Collection<int, SupportMessage>, next_after: string|null}
     */
    public function conversation(ErpLicenseContext $context, string $publicId, ?string $after): array
    {
        $this->limiter->hit($context, ErpRateLimiter::READ);

        $ticket = $this->owned($context, $publicId);
        $size = (int) config('support.erp.page_size');

        $query = SupportMessage::query()->where('ticket_id', $ticket->getKey())->where('kind', MessageKind::Reply->value)->orderBy('id');

        if ($after !== null) {
            $cursor = SupportMessage::query()->where('ticket_id', $ticket->getKey())->where('public_id', $after)->value('id');

            if ($cursor === null) {
                throw SupportErpException::validationFailed(['after']);
            }

            $query->where('id', '>', $cursor);
        }

        $page = $query->limit($size + 1)->get();
        $hasMore = $page->count() > $size;
        $messages = $page->take($size)->values();

        return [
            'ticket' => $ticket,
            'messages' => $messages,
            'next_after' => $hasMore ? (string) $messages->last()?->public_id : null,
        ];
    }

    /** Bu lisansın aynı idempotency anahtarıyla açılmış talebi (yoksa null). */
    private function existing(ErpLicenseContext $context, string $idempotencyKey): ?Ticket
    {
        return Ticket::query()->where('idempotency_key', $idempotencyKey)->where('license_id', $context->license->getKey())->first();
    }

    /**
     * Servis çağrısını çalıştırır; gönderen engelli ya da talep işlemi reddedildiyse ERP istisnasına çevirir.
     *
     * @template T
     *
     * @param  callable(): T  $operation
     * @return T
     */
    private function guarded(callable $operation): mixed
    {
        try {
            return $operation();
        } catch (SenderBlocked) {
            throw SupportErpException::senderBlocked();
        } catch (TicketOperationRejected $exception) {
            report($exception);

            throw SupportErpException::unavailable();
        }
    }

    /** Talep yalnız bu lisansa aitse döner; başka lisans veya olmayan talep için aynı `404`. */
    private function owned(ErpLicenseContext $context, string $publicId): Ticket
    {
        return Ticket::query()
            ->where('public_id', $publicId)
            ->where('license_id', $context->license->getKey())
            ->first() ?? throw SupportErpException::ticketNotFound();
    }

    /** `license_id` sütunu doldurulamaz (yalnız servis yazar); kanal hattı bağı tek bir sorguyla kurar. */
    private function bindLicense(Ticket $ticket, ErpLicenseContext $context): void
    {
        Ticket::query()->whereKey($ticket->getKey())->update(['license_id' => $context->license->getKey()]);
        $ticket->setAttribute('license_id', $context->license->getKey());
    }

    /** `urgent` yalnız yapılandırma izin verirse; aksi halde `high`. */
    private function priority(string $requested): TicketPriority
    {
        $priority = TicketPriority::from($requested);

        return $priority === TicketPriority::Urgent && ! config('support.erp.allow_urgent') ? TicketPriority::High : $priority;
    }

    /** @param array<string, mixed> $diagnostics */
    private function writeDiagnostics(Ticket $ticket, array $diagnostics): void
    {
        $clean = $this->diagnostics->filter($diagnostics);

        if ($clean === []) {
            return;
        }

        $lines = collect($clean)->map(fn (string|array $value, string $field): string => $field.': '.(is_array($value) ? implode(', ', $value) : $value));

        $this->notes->write($ticket, __('support_inbound.notes.erp_diagnostics')."\n".$lines->implode("\n"));
    }
}
