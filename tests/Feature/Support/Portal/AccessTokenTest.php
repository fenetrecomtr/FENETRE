<?php

use App\Models\Support\AccessToken;
use App\Services\Support\Portal\AccessTokenService;
use Illuminate\Support\Carbon;
use Tests\Feature\Support\Portal\PortalTestHelpers;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
    $this->tokens = app(AccessTokenService::class);
});

afterEach(fn () => Carbon::setTestNow());

it('stores only the SHA-256 digest of the raw token', function () {
    [$ticket, $raw] = PortalTestHelpers::ticketWithToken();

    $row = AccessToken::query()->where('ticket_id', $ticket->getKey())->sole();

    expect($raw)->toMatch('/^[A-Za-z0-9_-]{64}$/')
        ->and($row->token_hash)->toBe(hash('sha256', $raw))
        ->and($row->token_hash)->not->toBe($raw)
        ->and(AccessToken::query()->where('token_hash', $raw)->exists())->toBeFalse()
        ->and($row->email)->toBe('ada@example.com');
});

it('verifies a token only for its own ticket', function () {
    [$mine, $rawMine] = PortalTestHelpers::ticketWithToken('ada@example.com');
    [$other] = PortalTestHelpers::ticketWithToken('bob@example.com');

    expect($this->tokens->verifyForTicket($rawMine, $mine))->not->toBeNull()
        ->and($this->tokens->verifyForTicket($rawMine, $other))->toBeNull();
});

it('rejects expired, revoked, malformed and empty tokens', function () {
    [$ticket, $raw] = PortalTestHelpers::ticketWithToken();

    expect($this->tokens->verifyForTicket('', $ticket))->toBeNull()
        ->and($this->tokens->verifyForTicket(null, $ticket))->toBeNull()
        ->and($this->tokens->verifyForTicket('short', $ticket))->toBeNull()
        ->and($this->tokens->verifyForTicket(str_repeat('a', 64), $ticket))->toBeNull();

    $this->tokens->revokeForTicket($ticket);
    expect($this->tokens->verifyForTicket($raw, $ticket))->toBeNull();

    $fresh = $this->tokens->issueForTicket($ticket);
    expect($this->tokens->verifyForTicket($fresh, $ticket))->not->toBeNull();

    Carbon::setTestNow(now()->addDays(config('support.portal.token_ttl_days'))->addMinute());
    expect($this->tokens->verifyForTicket($fresh, $ticket))->toBeNull();
});

it('keeps a fixed lifetime and does not slide on use', function () {
    [$ticket, $raw] = PortalTestHelpers::ticketWithToken();
    $expires = AccessToken::query()->where('ticket_id', $ticket->getKey())->value('expires_at');

    Carbon::setTestNow(now()->addDays(10));
    $this->tokens->verifyForTicket($raw, $ticket);

    expect(AccessToken::query()->where('ticket_id', $ticket->getKey())->value('expires_at'))->toEqual($expires);
});

it('lets a lookup token open only tickets of the same email address', function () {
    [$mine] = PortalTestHelpers::ticketWithToken('ada@example.com');
    [$other] = PortalTestHelpers::ticketWithToken('bob@example.com');

    $lookup = $this->tokens->issueLookup('ADA@example.com');

    expect($this->tokens->verifyLookup($lookup))->not->toBeNull()
        ->and($this->tokens->verifyForTicket($lookup, $mine))->not->toBeNull()
        ->and($this->tokens->verifyForTicket($lookup, $other))->toBeNull();
});

it('prunes expired and revoked tokens only', function () {
    [$ticket, $raw] = PortalTestHelpers::ticketWithToken();
    $expired = $this->tokens->issueForTicket($ticket);
    $revokedLongAgo = $this->tokens->issueForTicket($ticket);
    $revokedToday = $this->tokens->issueForTicket($ticket);
    $expiredToday = $this->tokens->issueForTicket($ticket);

    AccessToken::query()->where('token_hash', hash('sha256', $expired))->update(['expires_at' => now()->subDays(3)]);
    AccessToken::query()->where('token_hash', hash('sha256', $revokedLongAgo))->update(['revoked_at' => now()->subDays(3)]);
    AccessToken::query()->where('token_hash', hash('sha256', $revokedToday))->update(['revoked_at' => now()]);
    AccessToken::query()->where('token_hash', hash('sha256', $expiredToday))->update(['expires_at' => now()->subHour()]);

    // Yalnız bir günden eski süresi dolan/iptal edilenler silinir; toleransın içindekiler ve geçerli jeton kalır.
    expect($this->tokens->pruneExpired())->toBe(2)
        ->and(AccessToken::query()->whereIn('token_hash', [hash('sha256', $expired), hash('sha256', $revokedLongAgo)])->count())->toBe(0)
        ->and(AccessToken::query()->whereIn('token_hash', [hash('sha256', $revokedToday), hash('sha256', $expiredToday)])->count())->toBe(2)
        ->and($this->tokens->verifyForTicket($raw, $ticket))->not->toBeNull();
});
