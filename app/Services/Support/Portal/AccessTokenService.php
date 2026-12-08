<?php

namespace App\Services\Support\Portal;

use App\Enums\Support\AccessTokenScope;
use App\Models\Support\AccessToken;
use App\Models\Support\Ticket;

/**
 * Müşteri takip bağlantılarının jetonları. Ham jeton yalnız e-postada bulunur; veritabanında yalnız SHA-256
 * özeti durur. Jeton tek bir talebe (`ticket` kapsamı) ya da bir e-postanın taleplerini listelemeye
 * (`lookup` kapsamı) bağlıdır; ömrü sabittir ve kullanımla uzamaz.
 */
class AccessTokenService
{
    /** Ham jetonun biçimi: 48 bayt -> 64 karakter base64url. */
    private const FORMAT = '/^[A-Za-z0-9_-]{64}$/';

    public function __construct(private readonly PortalConfig $config) {}

    /** Talep için yeni jeton üretir ve HAM değeri döndürür (yalnız bu çağrıda görülebilir). */
    public function issueForTicket(Ticket $ticket): string
    {
        return $this->create($ticket->getKey(), $ticket->requester_email, AccessTokenScope::Ticket, now()->addDays($this->config->tokenTtlDays()));
    }

    /** E-postanın taleplerini listeleyen kısa ömürlü jeton. */
    public function issueLookup(string $email): string
    {
        return $this->create(null, mb_strtolower(trim($email)), AccessTokenScope::Lookup, now()->addHours($this->config->lookupTtlHours()));
    }

    /**
     * Jeton bu talebe erişim veriyor mu? `ticket` jetonu yalnız kendi talebine; `lookup` jetonu yalnız kendi
     * e-postasının taleplerine geçerlidir. Başka talep, süre dolumu ve iptal -> null.
     */
    public function verifyForTicket(?string $raw, Ticket $ticket): ?AccessToken
    {
        $token = $this->find($raw);

        if ($token === null || ! $token->isUsable()) {
            return null;
        }

        $belongs = match ($token->scope) {
            AccessTokenScope::Ticket => (int) $token->ticket_id === (int) $ticket->getKey(),
            AccessTokenScope::Lookup => hash_equals($token->email, mb_strtolower($ticket->requester_email)),
        };

        return $belongs ? $this->markUsed($token) : null;
    }

    public function verifyLookup(?string $raw): ?AccessToken
    {
        $token = $this->find($raw);

        if ($token === null || $token->scope !== AccessTokenScope::Lookup || ! $token->isUsable()) {
            return null;
        }

        return $this->markUsed($token);
    }

    /** Talebe ait tüm jetonları anında geçersiz kılar ("bağlantıyı iptal et"). */
    public function revokeForTicket(Ticket $ticket): int
    {
        return AccessToken::query()->where('ticket_id', $ticket->getKey())->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }

    /** Süresi dolmuş veya iptal edilmiş jetonları siler. */
    public function pruneExpired(): int
    {
        return AccessToken::query()->where(fn ($query) => $query->where('expires_at', '<', now()->subDay())->orWhere('revoked_at', '<', now()->subDay()))->delete();
    }

    public function hash(string $raw): string
    {
        return hash('sha256', $raw);
    }

    private function create(?int $ticketId, string $email, AccessTokenScope $scope, \DateTimeInterface $expiresAt): string
    {
        $raw = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');

        (new AccessToken)->forceFill([
            'ticket_id' => $ticketId,
            'email' => $email,
            'token_hash' => $this->hash($raw),
            'scope' => $scope,
            'expires_at' => $expiresAt,
            'created_at' => now(),
        ])->save();

        return $raw;
    }

    private function find(?string $raw): ?AccessToken
    {
        if ($raw === null || preg_match(self::FORMAT, $raw) !== 1) {
            return null;
        }

        $hash = $this->hash($raw);
        $token = AccessToken::query()->where('token_hash', $hash)->first();

        return $token !== null && hash_equals($token->token_hash, $hash) ? $token : null;
    }

    /** Son kullanımı işaretler (dakikada en çok bir yazım). */
    private function markUsed(AccessToken $token): AccessToken
    {
        AccessToken::query()->whereKey($token->getKey())
            ->where(fn ($query) => $query->whereNull('last_used_at')->orWhere('last_used_at', '<', now()->subMinute()))
            ->update(['last_used_at' => now()]);

        return $token;
    }
}
