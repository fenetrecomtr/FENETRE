<?php

namespace App\Policies;

use App\Models\Comms\NotificationRule;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Bildirim kuralları (matris hücreleri): görüntüleme `notification_rules.view`, hücre değiştirme `notification_rules.manage`; kilitli hücre değişmez. */
class NotificationRulePolicy extends PermissionPolicy
{
    protected array $actions = [
        'update' => 'manage',
    ];

    protected function group(): string
    {
        return 'notification_rules';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $record): bool
    {
        return $record instanceof NotificationRule && ! $record->is_locked && parent::update($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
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
