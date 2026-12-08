<?php

use App\Enums\Support\TicketStatus;
use App\Models\Api\PersonalAccessToken;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Api\ApiScope;

require_once __DIR__.'/ApiTestHelpers.php';

/*
| Kapsam denetimi idempotency'den önce çalışır: kapsamı sonradan daraltılan ya da iptal edilen jeton,
| kayıtlı idempotency yanıtını yeniden oynatamaz.
*/

it('does not replay a stored idempotent response after the token lost the scope', function (): void {
    $owner = User::factory()->owner()->create();
    $plain = apiToken($owner, ApiScope::grantableTo($owner));
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);
    $headers = apiHeaders($plain, ['Idempotency-Key' => 'scope-order-1']);
    $url = '/api/v1/tickets/'.$ticket->public_id.'/replies';

    $this->postJson($url, ['body' => 'Once'], $headers)->assertCreated();
    $this->postJson($url, ['body' => 'Once'], $headers)->assertCreated()->assertHeader('Idempotent-Replayed', 'true');

    // Kapsam daraltıldı: aynı anahtar ve gövdeyle yeniden oynatma artık 403 verir.
    $token = PersonalAccessToken::query()->sole();
    $token->forceFill(['abilities' => [ApiScope::Access->value, ApiScope::CustomersRead->value]])->save();

    $this->postJson($url, ['body' => 'Once'], $headers)
        ->assertForbidden()
        ->assertHeaderMissing('Idempotent-Replayed');
});

it('does not replay for a revoked token', function (): void {
    $owner = User::factory()->owner()->create();
    $plain = apiToken($owner, ApiScope::grantableTo($owner));
    $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);
    $headers = apiHeaders($plain, ['Idempotency-Key' => 'scope-order-2']);
    $url = '/api/v1/tickets/'.$ticket->public_id.'/replies';

    $this->postJson($url, ['body' => 'Once'], $headers)->assertCreated();

    PersonalAccessToken::query()->sole()->forceFill(['revoked_at' => now()])->save();

    $this->postJson($url, ['body' => 'Once'], $headers)->assertUnauthorized();
});
