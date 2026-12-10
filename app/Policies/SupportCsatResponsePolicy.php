<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Memnuniyet sonuçları: müşteri yanıtıdır, panelden yalnız okunur (`support_csat.view`); değiştirilmez, silinmez. */
class SupportCsatResponsePolicy extends PermissionPolicy
{
    use ImmutableRecordRules;

    protected function group(): string
    {
        return 'support_csat';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $record): bool
    {
        return false;
    }
}
