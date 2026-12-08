<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Engel listesi: tüm işlemler `support_blocklist.manage` ister (görüntüleme dahil). */
class SupportBlockedSenderPolicy extends PermissionPolicy
{
    protected array $actions = [
        'viewAny' => 'manage',
        'view' => 'manage',
        'create' => 'manage',
        'update' => 'manage',
        'delete' => 'manage',
        'deleteAny' => 'manage',
    ];

    protected function group(): string
    {
        return 'support_blocklist';
    }

    public function restore(User $user, Model $record): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
