<?php

namespace Tests\Feature\Support\Portal;

use App\Enums\Support\TicketChannel;
use App\Models\Support\Ticket;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\Portal\AccessTokenService;
use App\Services\Support\TicketService;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Portal testlerinin ortak kurulum yardımcıları. */
final class PortalTestHelpers
{
    /** Servis üzerinden talep açar ve ham takip jetonunu döndürür. */
    public static function ticketWithToken(string $email = 'ada@example.com', array $overrides = []): array
    {
        $ticket = app(TicketService::class)->open(new OpenTicketData(...[
            'subject' => 'Lisans etkinleştirilemiyor',
            'body' => 'Etkinleştirme hata veriyor, yardımcı olur musunuz?',
            'requesterName' => 'Ada Lovelace',
            'requesterEmail' => $email,
            'channel' => TicketChannel::WebForm,
            ...$overrides,
        ]));

        return [$ticket, app(AccessTokenService::class)->issueForTicket($ticket)];
    }

    /**
     * Bağlantıyı bir tarayıcı gibi açar: jetonlu adres çerezi kurup jetonsuz adrese yönlendirir. Test istemcisi çerezleri
     * kendiliğinden taşımadığı için yönlendirmedeki çerezler sonraki isteklere elle eklenir.
     */
    public static function follow(TestCase $test, string $url): TestResponse
    {
        $response = $test->get($url);

        if (! $response->isRedirect()) {
            return $response;
        }

        foreach ($response->headers->getCookies() as $cookie) {
            $test->withCookie($cookie->getName(), (string) $response->getCookie($cookie->getName())?->getValue());
        }

        return $test->get((string) $response->headers->get('Location'));
    }

    public static function ticketUrl(Ticket $ticket, ?string $token): string
    {
        return route('support.portal.ticket', ['ticketRef' => $ticket->public_id, 'token' => $token]);
    }
}
