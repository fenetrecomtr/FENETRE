<?php

namespace App\Models\Api;

use App\Models\User;
use App\Services\Api\ApiScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken as SanctumToken;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * API kişisel erişim jetonu (Sanctum jetonunun genişletilmişi).
 *
 * `abilities` alanı izin değil KAPSAM listesidir (`ApiScope`). Etkin yetki, jeton kapsamı ile sahibinin güncel rol izninin
 * kesişimidir. Ham jeton değeri hiçbir yerde saklanmaz: yalnız SHA-256 özeti tutulur ve ham değer oluşturulurken bir kez gösterilir.
 * İptal, `revoked_at` ile birlikte `expires_at` değerini de şimdiye çeker; böylece Sanctum'un kendi doğrulaması da jetonu reddeder.
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property list<string>|null $abilities
 * @property list<string>|null $ip_allowlist
 * @property string|null $last_used_ip
 * @property Carbon|null $last_used_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $revoked_at
 * @property int|null $revoked_by
 * @property int|null $created_by
 * @property User|null $tokenable
 */
class PersonalAccessToken extends SanctumToken
{
    /** Durum etiketleri (`status()` dönüş değerleri). */
    public const STATUS_ACTIVE = 'active';

    public const STATUS_REVOKED = 'revoked';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = ['name', 'description', 'token', 'abilities', 'ip_allowlist', 'expires_at', 'created_by'];

    protected function casts(): array
    {
        return [
            'abilities' => 'json',
            'ip_allowlist' => 'json',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'renewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Jeton bu kapsamı kullanabilir mi? Kapsam jetonda kayıtlı VE sahibinin rol izni hâlâ veriyor olmalıdır.
     *
     * @param  string  $ability
     */
    public function can($ability): bool
    {
        $scope = ApiScope::tryFrom((string) $ability);
        $owner = $this->tokenable;

        if ($scope === null || ! $owner instanceof User || ! in_array($scope->value, $this->abilities ?? [], true)) {
            return false;
        }

        return $scope->grantedTo($owner);
    }

    public function cant($ability): bool
    {
        return ! $this->can($ability);
    }

    /**
     * Sahibinin izniyle kesişen etkin kapsamlar.
     *
     * @return list<string>
     */
    public function effectiveScopes(): array
    {
        return array_values(array_filter(
            array_map(static fn (ApiScope $scope): string => $scope->value, ApiScope::cases()),
            fn (string $scope): bool => $this->can($scope),
        ));
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Jeton yenilendi mi? (Eski jeton geçiş süresince geçerli kalır ama yeniden yenilenemez.) */
    public function isRenewed(): bool
    {
        return $this->renewed_at !== null;
    }

    /** `active`, `revoked` veya `expired`. */
    public function status(): string
    {
        return match (true) {
            $this->isRevoked() => self::STATUS_REVOKED,
            $this->isExpired() => self::STATUS_EXPIRED,
            default => self::STATUS_ACTIVE,
        };
    }

    /** IP izin listesi boşsa her IP'ye açıktır; doluysa tek IP veya CIDR eşleşmesi gerekir. */
    public function allowsIp(?string $ip): bool
    {
        $allowlist = $this->ip_allowlist ?? [];

        if ($allowlist === []) {
            return true;
        }

        return $ip !== null && IpUtils::checkIp($ip, $allowlist);
    }

    /** Jeton sahibi etkin, silinmemiş ve kilitli değil mi? */
    public function ownerIsUsable(): bool
    {
        $owner = $this->tokenable;

        return $owner instanceof User && $owner->is_active && ! $owner->trashed() && ! $owner->isLocked();
    }
}
