<?php

namespace App\Policies;

use App\Models\Support\SupportQueue;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Destek kuyrukları. Görüntüleme `support_queues.view`; oluşturma, düzenleme, silme ve geri alma `support_queues.manage`.
 * Varsayılan kuyruk silinemez; bilet içeren kuyruk silinmez (pasifleştirilir).
 */
class SupportQueuePolicy extends PermissionPolicy
{
    protected array $actions = [
        'create' => 'manage',
        'update' => 'manage',
        'delete' => 'manage',
        'deleteAny' => 'manage',
        'restore' => 'manage',
        'restoreAny' => 'manage',
    ];

    protected function group(): string
    {
        return 'support_queues';
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof SupportQueue
            && ! $record->is_default
            && ! $record->tickets()->withTrashed()->exists()
            && parent::delete($user, $record);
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
