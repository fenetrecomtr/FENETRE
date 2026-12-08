<?php

namespace App\Services\Api;

use App\Auth\Permission;
use App\Models\User;

/**
 * API kapsamları (jeton yetenekleri). Kapsam bir izin DEĞİLDİR: jeton yalnız sahibinin rol izninin zaten verdiği
 * kapsamı taşıyabilir ve etkin yetki her istekte "jeton kapsamı ∩ sahibin güncel rol izni" olarak hesaplanır;
 * sahibin rolü düşerse jeton da kendiliğinden daralır.
 */
enum ApiScope: string
{
    /** Zorunlu temel kapsam: jetonun API'ye girmesine izin verir, tek başına veri okutmaz. */
    case Access = 'api:access';
    case CustomersRead = 'customers:read';
    case LicensesRead = 'licenses:read';
    case TicketsRead = 'tickets:read';
    case TicketsReply = 'tickets:reply';
    case PaymentsRead = 'payments:read';

    /** Kapsamın dayandığı panel izni; temel kapsamın izni yoktur. */
    public function permission(): ?Permission
    {
        return match ($this) {
            self::Access => null,
            self::CustomersRead => Permission::CustomersView,
            self::LicensesRead => Permission::LicensesView,
            self::TicketsRead => Permission::TicketsView,
            self::TicketsReply => Permission::TicketsUpdate,
            self::PaymentsRead => Permission::PaymentsView,
        };
    }

    /** Kullanıcı bu kapsamı kullanabilir mi? */
    public function grantedTo(User $user): bool
    {
        $permission = $this->permission();

        return $permission === null ? $user->is_active : $user->hasPermission($permission);
    }

    public function label(): string
    {
        return __('api.scopes.'.$this->value);
    }

    /**
     * Kullanıcının seçebileceği kapsamlar (temel kapsam her zaman otomatik eklenir, listede yoktur).
     *
     * @return list<self>
     */
    public static function grantableTo(User $user): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $scope): bool => $scope !== self::Access && $scope->grantedTo($user),
        ));
    }
}
