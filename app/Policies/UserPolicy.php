<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Users\UserProtection;
use Illuminate\Database\Eloquent\Model;

/**
 * Kullanıcı kayıtları. İzin (`users.*`) rolden gelir; kayıt kuralı rütbedir: kendi hesabın ve
 * senden yüksek/eşit rütbeli hesaplar yönetilemez, yalnızca görüntülenir. Kalıcı silme (`forceDelete`) yoktur.
 * Sahip bypass'ı `Gate::before` ile gelir; bu yüzden aynı kurallar `UserProtection` aracılığıyla
 * Resource ve servis katmanında da uygulanır.
 */
class UserPolicy extends PermissionPolicy
{
    public function __construct(private readonly UserProtection $protection) {}

    /** Silinmiş hesabı geri yükleme `users.delete` iznine bağlıdır. */
    protected array $actions = ['restore' => 'delete', 'restoreAny' => 'delete', 'forceDelete' => 'none', 'forceDeleteAny' => 'none'];

    protected function group(): string
    {
        return 'users';
    }

    public function update(User $user, Model $record): bool
    {
        return parent::update($user, $record) && $record instanceof User && $this->protection->mayManage($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return parent::delete($user, $record) && $record instanceof User && $this->protection->mayManage($user, $record);
    }

    public function restore(User $user, Model $record): bool
    {
        return parent::restore($user, $record) && $record instanceof User && $this->protection->mayManage($user, $record);
    }
}
