<?php

namespace App\Services\Support\Notifications;

use App\Enums\Comms\NotificationEvent;
use App\Enums\Support\SupportNotificationEvent;
use App\Filament\Resources\Support\Tickets\TicketResource;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Comms\NotificationDispatcher;
use App\Services\Comms\Recipient;
use App\Services\Support\Portal\AccessTokenService;
use App\Services\Support\Portal\AgentNamePresenter;
use App\Services\Support\Portal\CsatService;
use App\Services\Support\Portal\PortalLinks;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Destek olaylarını iletişim altyapısına (`NotificationDispatcher`) bağlar. Kanal, tercih, bastırma ve şablon
 * mantığı orada kalır; burada yalnız kime, hangi katalog olayıyla ve hangi değişkenlerle gönderileceği seçilir.
 *
 * Çift gönderim olmaz: her gönderim olay + kayıt kimliğinden türeyen tekilleştirme anahtarı taşır. Katalogda karşılığı
 * olmayan olaylar (yükseltme, bekleme hatırlatması) bilerek göndermez.
 */
class CommsSupportNotifier implements SupportNotifier
{
    /** Bildirim gövdesindeki yanıt özetinin en çok uzunluğu. */
    private const EXCERPT_LENGTH = 280;

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
        private readonly AccessTokenService $tokens,
        private readonly CsatService $csat,
        private readonly PortalLinks $links,
        private readonly AgentNamePresenter $agentNames,
    ) {}

    public function notify(SupportNotificationEvent $event, Ticket $ticket, array $context = []): void
    {
        match ($event) {
            SupportNotificationEvent::TicketOpenedAcknowledgement => $this->toRequester(NotificationEvent::SupportTicketReceived, $ticket, 'ack:'.$ticket->getKey()),
            SupportNotificationEvent::AgentReplied => $this->agentReplied($ticket, $context),
            SupportNotificationEvent::TicketResolved => $this->resolved($ticket),
            SupportNotificationEvent::NewTicketInQueue => $this->newInQueue($ticket),
            SupportNotificationEvent::TicketAssigned => $this->assigned($ticket, $context),
            SupportNotificationEvent::CustomerReplied => $this->customerReplied($ticket, $context),
            SupportNotificationEvent::SlaWarning => $this->sla(NotificationEvent::SupportTicketSlaWarning, $ticket, $context),
            SupportNotificationEvent::SlaBreached => $this->sla(NotificationEvent::SupportTicketSlaBreached, $ticket, $context),
            // Katalogda karşılığı yok: yükseltme zaten yeni kuyruğun üyelerine "yeni talep" olarak görünür.
            SupportNotificationEvent::TicketEscalated, SupportNotificationEvent::PendingReminder => null,
        };
    }

    /**
     * Müşteriye giden olaylar: imzalı takip bağlantısı taşır.
     *
     * @param  array<string, string>  $data  Şablona eklenen olaya özgü değişkenler
     */
    private function toRequester(NotificationEvent $event, Ticket $ticket, string $dedupe, array $data = []): void
    {
        // Tekilleştirilen (zaten gönderilmiş) bildirim için jeton üretilmez: `support_access_tokens` gönderim başına en çok bir satır alır.
        if (! $this->claim($dedupe)) {
            return;
        }

        $this->dispatcher->dispatch($event, [
            'subject' => $ticket,
            'recipients' => [$this->requester($ticket)],
            'data' => [...$this->ticketData($ticket), 'action_url' => $this->links->ticket($ticket, $this->tokens->issueForTicket($ticket)), ...$data],
            'dedupe' => $dedupe,
        ]);
    }

    /**
     * Ajan yanıtı: istekçiye ve (varsa) e-posta izleyicilerine kopya gider. İzleyiciler yalnız kimliği doğrulanmış istekçinin
     * iletisinden eklenebildiği için (bkz. `InboundEmailProcessor`) kopya almaları istekçinin açık tercihidir.
     *
     * @param  array<string, mixed>  $context
     */
    private function agentReplied(Ticket $ticket, array $context): void
    {
        $message = $this->message($context);
        $dedupe = 'agent-reply:'.($message?->getKey() ?? $ticket->message_count);

        if (! $this->claim($dedupe)) {
            return;
        }

        $data = [
            ...$this->ticketData($ticket),
            'action_url' => $this->links->ticket($ticket, $this->tokens->issueForTicket($ticket)),
            'agent.name' => $message === null ? '' : $this->agentNames->display($message),
            'reply.excerpt' => $message === null ? '' : Str::limit($message->body_text, self::EXCERPT_LENGTH),
        ];

        $recipients = [$this->requester($ticket), ...$this->followerRecipients($ticket)];

        foreach ($recipients as $recipient) {
            $this->dispatcher->dispatch(NotificationEvent::SupportTicketRepliedStaff, [
                'subject' => $ticket,
                'recipients' => [$recipient],
                'data' => $data,
                'dedupe' => $dedupe,
            ]);
        }
    }

    /** @return list<Recipient> */
    private function followerRecipients(Ticket $ticket): array
    {
        return array_values($ticket->followers()->whereNotNull('email')->get()
            ->reject(fn ($follower): bool => strcasecmp((string) $follower->email, $ticket->requester_email) === 0)
            ->map(fn ($follower): Recipient => Recipient::raw((string) $follower->email, $ticket->requester_locale, $follower->name))
            ->all());
    }

    /** Aynı bildirim anahtarı için tek hak: ilk çağrı `true`, tekrarlar `false`. */
    private function claim(string $dedupe): bool
    {
        return Cache::add('support:notified:'.hash('sha256', $dedupe), 1, now()->addDays(30));
    }

    /** Çözüm bildirimi ve memnuniyet anketi isteği (anket döngüde bir kez). */
    private function resolved(Ticket $ticket): void
    {
        $cycle = $ticket->reopened_count + 1;
        $this->toRequester(NotificationEvent::SupportTicketResolved, $ticket, 'resolved:'.$ticket->getKey().':'.$cycle);

        if (! $this->claim('csat:'.$ticket->getKey().':'.$cycle)) {
            return;
        }

        $rawCsat = $this->csat->issue($ticket);

        if ($rawCsat === null) {
            return;
        }

        $this->dispatcher->dispatch(NotificationEvent::SupportCsatRequest, [
            'subject' => $ticket,
            'recipients' => [$this->requester($ticket)],
            'data' => [...$this->ticketData($ticket), 'action_url' => $this->links->csat($rawCsat)],
            'dedupe' => 'csat:'.$ticket->getKey().':'.$cycle,
        ]);
    }

    private function newInQueue(Ticket $ticket): void
    {
        $this->dispatcher->dispatch(NotificationEvent::SupportTicketCreated, $this->toStaff($ticket, $this->queueStaff($ticket), 'queue:'.$ticket->getKey(), ['customer.name' => $ticket->requester_name]));
    }

    /** @param  array<string, mixed>  $context */
    private function assigned(Ticket $ticket, array $context): void
    {
        $assignee = User::query()->whereKey($context['assignee_id'] ?? $ticket->assignee_id)->first();
        $actor = auth()->user();

        // Kendine atama bildirim üretmez.
        if ($assignee === null || $actor?->is($assignee)) {
            return;
        }

        $this->dispatcher->dispatch(NotificationEvent::SupportTicketAssigned, $this->toStaff($ticket, [$assignee], 'assigned:'.$ticket->getKey().':'.$assignee->getKey().':'.$ticket->version, [
            'assigned_by' => $actor->name ?? __('support_portal.notifications.system_actor'),
        ]));
    }

    /** @param  array<string, mixed>  $context */
    private function customerReplied(Ticket $ticket, array $context): void
    {
        $message = $this->message($context);
        $recipients = $ticket->assignee !== null ? [$ticket->assignee] : $this->queueStaff($ticket);

        $this->dispatcher->dispatch(NotificationEvent::SupportTicketRepliedCustomer, $this->toStaff($ticket, $recipients, 'customer-reply:'.($message?->getKey() ?? $ticket->message_count), ['customer.name' => $ticket->requester_name]));
    }

    /** @param  array<string, mixed>  $context */
    private function sla(NotificationEvent $event, Ticket $ticket, array $context): void
    {
        $clock = (string) ($context['clock'] ?? 'resolution');
        $due = $clock === 'first_response' ? $ticket->first_response_due_at : $ticket->resolution_due_at;
        $recipients = array_values(array_filter([$ticket->assignee, $ticket->queue?->manager]));

        $this->dispatcher->dispatch($event, $this->toStaff($ticket, $recipients ?: $this->queueStaff($ticket), $event->value.':'.$ticket->getKey().':'.$clock, [
            'sla.due_at' => $due,
        ]));
    }

    /**
     * @param  list<User>  $recipients
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function toStaff(Ticket $ticket, array $recipients, string $dedupe, array $extra = []): array
    {
        $context = [
            'subject' => $ticket,
            'data' => [...$this->ticketData($ticket), 'action_url' => TicketResource::getUrl('view', ['record' => $ticket]), ...$extra],
            'dedupe' => $dedupe,
        ];

        // Alıcı bulunamazsa kitle çözümlemesi (izinli yöneticiler) devreye girer.
        return $recipients === [] ? $context : [...$context, 'recipients' => $recipients];
    }

    /**
     * Kuyruğun uygun üyeleri; üye yoksa kuyruk sorumlusu; o da yoksa boş (kitle çözümlemesi).
     *
     * @return list<User>
     */
    private function queueStaff(Ticket $ticket): array
    {
        $members = array_values($ticket->queue?->members()->wherePivot('is_available', true)->where('users.is_active', true)->get()->all() ?? []);

        if ($members === [] && $ticket->queue?->manager !== null) {
            return [$ticket->queue->manager];
        }

        return $members;
    }

    private function requester(Ticket $ticket): Recipient
    {
        return Recipient::raw($ticket->requester_email, $ticket->requester_locale, $ticket->requester_name);
    }

    /** @return array<string, string> */
    private function ticketData(Ticket $ticket): array
    {
        return ['ticket.number' => $ticket->ticket_no, 'ticket.subject' => $ticket->subject];
    }

    /** @param  array<string, mixed>  $context */
    private function message(array $context): ?SupportMessage
    {
        return isset($context['message_id']) ? SupportMessage::query()->whereKey($context['message_id'])->first() : null;
    }
}
