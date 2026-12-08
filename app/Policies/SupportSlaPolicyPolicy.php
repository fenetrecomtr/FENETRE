<?php

namespace App\Policies;

use App\Models\Support\SupportSlaPolicy;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** SLA politikaları: görüntüleme `support_sla.view`, yönetim `support_sla.manage`. Varsayılan politika silinemez. */
class SupportSlaPolicyPolicy extends PermissionPolicy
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
        return 'support_sla';
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof SupportSlaPolicy && ! $record->is_default && parent::delete($user, $record);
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
