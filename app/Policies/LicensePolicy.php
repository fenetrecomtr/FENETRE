<?php

namespace App\Policies;

use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\LicenseStatus;
use App\Models\License;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Lisanslar (`licenses.*`). İptal edilmiş lisans değiştirilemez; silme yalnızca iptal edilmiş ve aktif alan adı
 * bağı kalmamış lisansta mümkündür; kalıcı silme hiç yoktur. Anahtarı gösterme/yenileme, iptal ve bağ sıfırlama
 * kritik izinlerdir (parola yeniden doğrulaması — sudo modu — gerektirir).
 */
class LicensePolicy extends PermissionPolicy implements GuardsRecordState
{
    protected array $actions = [
        'revealKey' => 'reveal_key',
        'rotateKey' => 'rotate_key',
        'revoke' => 'revoke',
        'suspend' => 'update',
        'releaseActivation' => 'reset_activation',
    ];

    protected function group(): string
    {
        return 'licenses';
    }

    public function update(User $user, Model $record): bool
    {
        return $record instanceof License && $record->status !== LicenseStatus::Revoked && parent::update($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof License
            && ! $record->trashed()
            && $record->status === LicenseStatus::Revoked
            && ! $record->activations()->where('status', ActivationStatus::Active)->exists()
            && parent::delete($user, $record);
    }

    public function restore(User $user, Model $record): bool
    {
        return $record instanceof License && $record->trashed() && parent::restore($user, $record);
    }

    /** Lisans kaydı kalıcı silinmez; geçmişi ve istek günlüğü bağları korunur. */
    public function forceDelete(User $user, Model $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function revealKey(User $user, License $license): bool
    {
        return $this->allows($user, 'revealKey');
    }

    public function rotateKey(User $user, License $license): bool
    {
        return $license->status !== LicenseStatus::Revoked && $this->allows($user, 'rotateKey');
    }

    public function revoke(User $user, License $license): bool
    {
        return $license->status !== LicenseStatus::Revoked && $this->allows($user, 'revoke');
    }

    public function suspend(User $user, License $license): bool
    {
        return $license->status === LicenseStatus::Active && $this->allows($user, 'suspend');
    }

    public function releaseActivation(User $user, License $license): bool
    {
        return $this->allows($user, 'releaseActivation');
    }
}
