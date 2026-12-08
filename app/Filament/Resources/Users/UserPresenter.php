<?php

namespace App\Filament\Resources\Users;

use App\Enums\UserRole;
use App\Models\User;

/** Kullanıcı ekranlarının ortak gösterim kuralları: durum etiketi ve rozet renkleri. */
final class UserPresenter
{
    /** Hesabın görünen durumu: `deleted`, `inactive`, `locked`, `invited` veya `active`. */
    public static function status(User $user): string
    {
        return match (true) {
            $user->trashed() => 'deleted',
            ! $user->is_active => 'inactive',
            $user->isLocked() => 'locked',
            $user->isInvitationPending() => 'invited',
            default => 'active',
        };
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            'active' => 'success',
            'invited' => 'info',
            'locked' => 'warning',
            default => 'gray',
        };
    }

    public static function role(UserRole $role): string
    {
        return match ($role) {
            UserRole::Owner => 'danger',
            UserRole::Admin => 'warning',
            UserRole::Editor => 'info',
            UserRole::Support => 'success',
            UserRole::Viewer => 'gray',
        };
    }
}
