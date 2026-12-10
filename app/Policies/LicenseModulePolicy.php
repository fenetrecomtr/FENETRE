<?php

namespace App\Policies;

use App\Enums\Licensing\LicenseStatus;
use App\Models\LicenseModule;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Lisans modül istisnaları: lisansın bir parçasıdır; görüntüleme ve değiştirme lisans izinlerine bağlıdır.
 * İptal edilmiş lisansın istisnaları değişmez (arayüz gizlemesine ek olarak doğrudan çağrıya karşı da korunur).
 */
class LicenseModulePolicy extends PermissionPolicy implements GuardsRecordState
{
    protected array $actions = [
        'create' => 'update',
        'delete' => 'update',
        'deleteAny' => 'update',
    ];

    protected function group(): string
    {
        return 'licenses';
    }

    public function update(User $user, Model $record): bool
    {
        return $this->licenseIsMutable($record) && parent::update($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->licenseIsMutable($record) && parent::delete($user, $record);
    }

    private function licenseIsMutable(Model $record): bool
    {
        return $record instanceof LicenseModule && $record->license?->status !== LicenseStatus::Revoked;
    }
}
