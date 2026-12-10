<?php

namespace App\Policies;

use App\Models\Billing\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Siparişler: görüntüleme/oluşturma/düzenleme ve iptal; yerleştirilmiş siparişin tutarı zaten model korumalıdır. */
class BillingOrderPolicy extends PermissionPolicy implements GuardsRecordState
{
    use ImmutableRecordRules;

    protected function group(): string
    {
        return 'orders';
    }

    /** Yalnız henüz ödeme almamış (sepet/bekleyen/başarısız) sipariş düzenlenebilir. */
    public function update(User $user, Model $record): bool
    {
        return $record instanceof Order && $record->status->isCancellable() && parent::update($user, $record);
    }

    public function cancel(User $user, Model $record): bool
    {
        return $record instanceof Order && $record->status->isCancellable() && $this->can($user, 'cancel');
    }
}
