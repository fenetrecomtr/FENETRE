<?php

namespace App\Policies;

use App\Models\Billing\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Abonelikler: düzenleme, iptal ve kritik düzeltmeler (ikram dönem, yeniden fiyat, şimdi yenile). */
class BillingSubscriptionPolicy extends PermissionPolicy implements GuardsRecordState
{
    use ImmutableRecordRules;

    protected array $actions = ['create' => 'update'];

    protected function group(): string
    {
        return 'subscriptions';
    }

    public function cancel(User $user, Model $record): bool
    {
        return $record instanceof Subscription && $record->status->isLive() && $this->can($user, 'cancel');
    }

    public function adjust(User $user, Model $record): bool
    {
        return $record instanceof Subscription && $record->status->isLive() && $this->can($user, 'adjust');
    }
}
