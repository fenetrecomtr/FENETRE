<?php

namespace App\Services\Api;

use App\Models\Api\PersonalAccessToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * API jetonlarının oluşturulması, iptali ve yenilenmesi. Yetki denetimi (kimin kimin adına jeton açabileceği)
 * çağıran katmandadır (Filament kaynağı); bu sınıf yalnız değişmezleri uygular: kapsam sahibin iznini aşamaz,
 * ömür üst sınırı aşılamaz, ham değer saklanmaz.
 */
class TokenService
{
    /** Yenilemede eski jetonun düşmeden önce yaşamaya devam ettiği süre (saat). */
    public const RENEW_GRACE_HOURS = 24;

    /**
     * @param  list<string>  $scopes  `ApiScope` değerleri; temel kapsam otomatik eklenir.
     * @param  list<string>  $ipAllowlist  Tek IP veya CIDR; boş = kısıt yok.
     * @param  int|null  $days  Ömür (gün); null = varsayılan.
     *
     * @throws InvalidArgumentException Kapsam sahibin iznini aşıyorsa, ömür/IP kuralı ihlal edildiyse.
     */
    public function issue(User $owner, string $name, array $scopes, ?int $days = null, array $ipAllowlist = [], ?string $description = null, ?User $creator = null): IssuedToken
    {
        $days ??= ApiOptions::tokenDefaultDays();

        if ($days < 1 || $days > ApiOptions::tokenMaxDays()) {
            throw new InvalidArgumentException(__('api.tokens.errors.lifetime', ['max' => ApiOptions::tokenMaxDays()]));
        }

        if (ApiOptions::requireIpAllowlist() && $ipAllowlist === []) {
            throw new InvalidArgumentException(__('api.tokens.errors.allowlist_required'));
        }

        $abilities = $this->normalizeScopes($owner, $scopes);

        $entropy = Str::random(40);
        $plain = config('sanctum.token_prefix', '').$entropy.hash('crc32b', $entropy);

        $token = new PersonalAccessToken;
        $token->tokenable()->associate($owner);
        $token->forceFill([
            'name' => $name,
            'description' => $description,
            'token' => hash('sha256', $plain),
            'abilities' => $abilities,
            'ip_allowlist' => $ipAllowlist === [] ? null : $ipAllowlist,
            'expires_at' => now()->addDays($days),
            'created_by' => ($creator ?? $owner)->getKey(),
        ])->save();

        return new IssuedToken($token, $token->getKey().'|'.$plain);
    }

    /** Jetonu iptal eder: anında geçersizdir (bitiş de şimdiye çekilir; Sanctum'un kendi doğrulaması da reddeder). */
    public function revoke(PersonalAccessToken $token, ?User $actor = null): void
    {
        if ($token->isRevoked()) {
            return;
        }

        $token->forceFill([
            'revoked_at' => now(),
            'revoked_by' => $actor?->getKey(),
            'expires_at' => now(),
        ])->save();
    }

    /**
     * Aynı ayarlarla yeni jeton üretir; eski jeton RENEW_GRACE_HOURS sonra düşer (istemcilerin geçiş süresi).
     */
    public function renew(PersonalAccessToken $token, ?User $actor = null): IssuedToken
    {
        $owner = $token->tokenable;

        if (! $owner instanceof User) {
            throw new InvalidArgumentException(__('api.tokens.errors.owner_missing'));
        }

        return DB::transaction(function () use ($token, $owner, $actor): IssuedToken {
            // Satır kilitlenip durum yeniden okunur: eşzamanlı ya da ardışık ikinci yenileme bu noktada reddedilir.
            $locked = PersonalAccessToken::query()->whereKey($token->getKey())->lockForUpdate()->first();

            if (! $locked instanceof PersonalAccessToken || $locked->status() !== PersonalAccessToken::STATUS_ACTIVE || $locked->isRenewed()) {
                throw new InvalidArgumentException(__('api.tokens.errors.not_renewable'));
            }

            $scopes = array_values(array_diff($locked->abilities ?? [], [ApiScope::Access->value]));

            $issued = $this->issue($owner, $locked->name, $scopes, ApiOptions::tokenDefaultDays(), $locked->ip_allowlist ?? [], $locked->description, $actor);

            $grace = now()->addHours(self::RENEW_GRACE_HOURS);
            $locked->forceFill([
                'renewed_at' => now(),
                'expires_at' => $locked->expires_at === null || $locked->expires_at->greaterThan($grace) ? $grace : $locked->expires_at,
            ])->save();

            return $issued;
        });
    }

    /**
     * Kapsamları doğrular: bilinmeyen kapsam ve sahibin izni olmayan kapsam reddedilir; temel kapsam eklenir.
     *
     * @param  list<string>  $scopes
     * @return list<string>
     */
    private function normalizeScopes(User $owner, array $scopes): array
    {
        $resolved = [ApiScope::Access];

        foreach (array_unique($scopes) as $value) {
            $scope = ApiScope::tryFrom($value) ?? throw new InvalidArgumentException(__('api.tokens.errors.unknown_scope', ['scope' => $value]));

            if ($scope === ApiScope::Access) {
                continue;
            }

            if (! $scope->grantedTo($owner)) {
                throw new InvalidArgumentException(__('api.tokens.errors.scope_not_granted', ['scope' => $value]));
            }

            $resolved[] = $scope;
        }

        return array_map(static fn (ApiScope $scope): string => $scope->value, $resolved);
    }
}
