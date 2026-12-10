<?php

namespace App\Policies;

use App\Enums\Licensing\ReleaseStatus;
use App\Models\LicenseRelease;
use App\Models\User;
use App\Services\Licensing\Release\ReleaseApproval;
use Illuminate\Database\Eloquent\Model;

/**
 * Güncelleme paketi sürümleri (`releases.*`). Yayımlanmış sürüm değişmez; yalnızca taslak/başarısız sürüm
 * düzenlenir ve silinir. Yayımlama ve geri çekme kritik izinlerdir.
 */
class LicenseReleasePolicy extends PermissionPolicy implements GuardsRecordState
{
    protected array $actions = [
        'publish' => 'publish',
        'withdraw' => 'withdraw',
    ];

    protected function group(): string
    {
        return 'releases';
    }

    public function update(User $user, Model $record): bool
    {
        return $this->isEditable($record) && parent::update($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->isEditable($record) && parent::delete($user, $record);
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

    public function publish(User $user, LicenseRelease $release): bool
    {
        return $release->status === ReleaseStatus::Draft
            && ! $release->trashed()
            && $this->allows($user, 'publish')
            && ! app(ReleaseApproval::class)->forbidsSelfApproval($user, $release);
    }

    public function withdraw(User $user, LicenseRelease $release): bool
    {
        return $release->status === ReleaseStatus::Published && $this->allows($user, 'withdraw');
    }

    /** Yalnız atılmamış taslak ya da başarısız sürüm değiştirilebilir; atılan kayıt salt görüntülenir. */
    private function isEditable(Model $record): bool
    {
        return $record instanceof LicenseRelease
            && ! $record->trashed()
            && in_array($record->status, [ReleaseStatus::Draft, ReleaseStatus::Failed], true);
    }
}
