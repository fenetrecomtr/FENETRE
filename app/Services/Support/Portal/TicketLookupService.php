<?php

namespace App\Services\Support\Portal;

use App\Enums\Comms\NotificationEvent;
use App\Models\Support\Ticket;
use App\Services\Comms\NotificationDispatcher;
use App\Services\Comms\Recipient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * "Taleplerimi bul": e-postaya ait son taleplerin listesine kısa ömürlü bağlantı yollar. Çağıran her durumda aynı
 * yanıtı gösterir; bu sınıf adresin sistemde olup olmadığını dışarı sızdırmaz.
 */
class TicketLookupService
{
    public function __construct(
        private readonly AccessTokenService $tokens,
        private readonly PortalLinks $links,
        private readonly PortalConfig $config,
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    /** Eşleşen talep varsa bağlantıyı e-postayla gönderir. */
    public function request(string $email, string $locale): void
    {
        $email = mb_strtolower(trim($email));
        $latest = $this->recent($email)->first();

        if ($latest === null) {
            return;
        }

        // Aynı adrese saatte en çok bir bağlantı; tekilleştirilen istek için jeton da üretilmez.
        $dedupe = 'lookup:'.hash('sha256', $email).':'.now()->format('YmdH');

        if (! Cache::add('support:notified:'.hash('sha256', $dedupe), 1, now()->addHours(2))) {
            return;
        }

        $raw = $this->tokens->issueLookup($email);

        $this->dispatcher->dispatch(NotificationEvent::SupportTicketReceived, [
            'subject' => $latest,
            'recipients' => [Recipient::raw($email, $locale, $latest->requester_name)],
            'data' => [
                'ticket.number' => $latest->ticket_no,
                'ticket.subject' => $latest->subject,
                'action_url' => $this->links->lookup($raw),
            ],
            'dedupe' => $dedupe,
        ]);
    }

    /** @return Collection<int, Ticket> */
    public function recent(string $email)
    {
        return Ticket::query()
            ->forRequesterEmail($email)
            ->notSpam()
            ->where('created_at', '>=', now()->subDays($this->config->lookupWindowDays()))
            ->latest('created_at')
            ->limit(25)
            ->get();
    }
}
