<?php

namespace App\Policies;

use App\Models\Monitoring\Component;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Durum sayfası bileşenleri: görüntüleme `monitoring_settings.view`; oluşturma, düzenleme ve silme `monitoring_settings.manage`.
 * Çalışma süresi geçmişi ya da olayı olan bileşen silinmez (silme geçmişi siler, olayları sahipsiz bırakır); sayfadan kaldırmak için gizlenir.
 */
class MonitoringComponentPolicy extends PermissionPolicy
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
        return 'monitoring_settings';
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof Component && ! $this->hasHistory($record) && parent::delete($user, $record);
    }

    private function hasHistory(Component $component): bool
    {
        return $component->daily()->exists() || MonitoringIncident::query()->where('component_id', $component->getKey())->exists();
    }
}
