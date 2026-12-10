<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Ödemeler: görüntüleme/başlatma; tutar ve durum yalnız sağlayıcı olayı veya servisle değişir, yönetici arayüzünde
 * düzenlenmez (`update` yalnız inceleme işaretini kapatma gibi eylemleri kapsar).
 */
class BillingPaymentPolicy extends PermissionPolicy
{
    use ImmutableRecordRules;

    protected function group(): string
    {
        return 'payments';
    }

    public function sync(User $user, Model $record): bool
    {
        return $this->can($user, 'sync');
    }

    public function recordManual(User $user): bool
    {
        return $this->can($user, 'record_manual');
    }

    public function refund(User $user, Model $record): bool
    {
        return $this->can($user, 'refund');
    }
}
