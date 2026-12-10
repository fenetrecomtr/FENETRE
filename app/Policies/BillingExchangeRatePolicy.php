<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Döviz kurları: salt-ekleme kayıtlar; görüntüleme faturalama ayarları iznine bağlıdır, kurlar elle düzenlenmez veya silinmez. */
class BillingExchangeRatePolicy extends PermissionPolicy
{
    use ImmutableRecordRules;

    protected function group(): string
    {
        return 'settings_billing';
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
