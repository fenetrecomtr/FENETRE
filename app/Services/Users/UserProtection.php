<?php

namespace App\Services\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Kimlik ve yetki koruma kuralları. `UserObserver` her kayıt/silme yolunda (arayüz, servis, doğrudan model)
 * bu kuralları uygular; `Gate::before` politikayı atladığı için kurallar Gate'e değil modele konur.
 *
 * Kurallar:
 *  - Son etkin Sahip silinemez, pasife alınamaz, rolü düşürülemez.
 *  - Kimse kendi rolünü veya etkinlik durumunu değiştiremez, kendini silemez.
 *  - Oturum açmış bir kullanıcı yalnızca Yönetici/Sahip ise ve yalnızca kendisinden düşük rütbeli
 *    hesaplara dokunabilir; Yönetici Sahip veya Yönetici rolü atayamaz.
 *
 * `mayManage()` aynı kuralları arayüze (eylem görünürlüğü ve politika) sunar.
 * Konsol/kuyruk gibi oturumsuz yollar (kurulum komutları) "kim" kuralından muaftır, "son Sahip" kuralından değil.
 */
final class UserProtection
{
    /**
     * Rol veya etkinlik durumu değişikliğini denetler.
     *
     * @throws AuthorizationException
     */
    public function guardChange(User $target, ?User $actor): void
    {
        $original = $this->originalRole($target);
        $newRole = $target->role;

        if ($actor !== null) {
            $this->guardActor($actor, $target, $original);

            if ($target->isDirty('role') && ! $this->mayAssign($actor, $newRole)) {
                throw new AuthorizationException(__('users.protection.role_not_assignable'));
            }
        }

        $losesOwnership = $original === UserRole::Owner
            && ($newRole !== UserRole::Owner || ! $target->is_active);

        if ($losesOwnership && $this->isLastActiveOwner($target)) {
            throw new AuthorizationException(__('users.protection.last_owner'));
        }
    }

    /**
     * Silmeyi denetler.
     *
     * @throws AuthorizationException
     */
    public function guardDelete(User $target, ?User $actor): void
    {
        $original = $this->originalRole($target);

        if ($actor !== null) {
            $this->guardActor($actor, $target, $original);
        }

        // Bellekteki değerler değiştirilmiş olabilir; silme kararı veritabanındaki duruma bakar.
        if ($original === UserRole::Owner && (bool) $target->getOriginal('is_active') && $this->isLastActiveOwner($target)) {
            throw new AuthorizationException(__('users.protection.last_owner'));
        }
    }

    /**
     * Yeni hesap oluşturmayı denetler: oturumdaki kullanıcı yalnızca atayabileceği rolle hesap açabilir.
     *
     * @throws AuthorizationException
     */
    public function guardCreate(User $target, ?User $actor): void
    {
        if ($actor !== null && ! $this->mayAssign($actor, $target->role)) {
            throw new AuthorizationException(__('users.protection.role_not_assignable'));
        }
    }

    /**
     * Silinmiş hesabı geri yüklemeyi denetler (rütbe kuralı; son Sahip kuralı geri yüklemede geçerli değildir).
     *
     * @throws AuthorizationException
     */
    public function guardRestore(User $target, ?User $actor): void
    {
        if ($actor !== null) {
            $this->guardActor($actor, $target, $this->originalRole($target));
        }
    }

    /**
     * MFA sıfırlamayı denetler: yönetim kuralları geçerlidir ve son etkin Sahip'in MFA'sı sıfırlanamaz.
     * Kurtarma yolu, sunucu erişimi gerektiren `user:mfa-reset` komutudur (aktör yoktur, bu yüzden bu kontrol uygulanmaz).
     *
     * @throws AuthorizationException
     */
    public function guardMfaReset(User $target, ?User $actor): void
    {
        if ($actor !== null) {
            $this->guardActor($actor, $target, $target->role);

            if ($target->isOwner() && $target->is_active && $this->isLastActiveOwner($target)) {
                throw new AuthorizationException(__('users.protection.last_owner_mfa'));
            }
        }
    }

    /**
     * Aktör, hedef hesap üzerinde yönetim eylemi (düzenleme, parola/MFA sıfırlama, oturum kapatma, silme) yapabilir mi?
     * Kendi hesabı ve kendisinden yüksek/eşit rütbeli hesaplar (Sahip hariç) yönetilemez.
     */
    public function mayManage(User $actor, User $target): bool
    {
        if ($actor->is($target) || ! $this->isPrivilegedActor($actor)) {
            return false;
        }

        return $actor->isOwner() || $target->role->rank() < $actor->role->rank();
    }

    /**
     * Aktörün atayabileceği roller: Sahip hepsini, Yönetici yalnızca kendisinden düşük rütbelileri, diğerleri hiçbirini.
     *
     * @return list<UserRole>
     */
    public function assignableRoles(?User $actor): array
    {
        return array_values(array_filter(
            UserRole::cases(),
            fn (UserRole $role): bool => $actor !== null && $this->mayAssign($actor, $role),
        ));
    }

    private function mayAssign(User $actor, UserRole $role): bool
    {
        if (! $this->isPrivilegedActor($actor)) {
            return false;
        }

        return $actor->isOwner() || $role->rank() < $actor->role->rank();
    }

    /** @throws AuthorizationException */
    private function guardActor(User $actor, User $target, UserRole $targetRole): void
    {
        if ($actor->is($target)) {
            throw new AuthorizationException(__('users.protection.self_change'));
        }

        if (! $this->isPrivilegedActor($actor) || (! $actor->isOwner() && $targetRole->rank() >= $actor->role->rank())) {
            throw new AuthorizationException(__('users.protection.rank'));
        }
    }

    /** Kullanıcı yönetebilmek için etkin Sahip veya Yönetici olmalıdır. */
    private function isPrivilegedActor(User $actor): bool
    {
        return $actor->is_active && $actor->hasRole(UserRole::Owner, UserRole::Admin);
    }

    /** Kayıt öncesi (veritabanındaki) rol: değişiklik denetimi eski role göre yapılır. */
    private function originalRole(User $target): UserRole
    {
        $original = $target->getOriginal('role');

        return $original instanceof UserRole ? $original : $target->role;
    }

    /**
     * Hedef dışında etkin Sahip kalmıyor mu? Sorgu satırları kilitler; servis katmanı işlemi
     * `DB::transaction` içinde çalıştırdığı için eşzamanlı iki düşürme sıralanır.
     */
    private function isLastActiveOwner(User $target): bool
    {
        return ! User::query()
            ->where('role', UserRole::Owner->value)
            ->where('is_active', true)
            ->whereKeyNot($target->getKey())
            ->lockForUpdate()
            ->exists();
    }
}
