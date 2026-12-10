<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Filament/Laravel politika yeteneklerini (`viewAny`, `update` vb.) izin adlarına (`kaynak.eylem`) eşler.
 * Alt sınıf yalnızca kaynağı bildirir; farklı eşleme gereken yetenekleri `$actions` ile ezer.
 * Sahip bypass'ı `Gate::before` ile gelir; buradaki kurallar diğer roller içindir.
 */
abstract class PermissionPolicy
{
    /** @var array<string, string> Yetenek => varsayılan izin eylemi. */
    private const DEFAULT_ACTIONS = [
        'viewAny' => 'view',
        'view' => 'view',
        'create' => 'create',
        'update' => 'update',
        'delete' => 'delete',
        'deleteAny' => 'delete',
        'restore' => 'restore',
        'restoreAny' => 'restore',
        'forceDelete' => 'force_delete',
        'forceDeleteAny' => 'force_delete',
    ];

    /**
     * Varsayılandan farklı eşlemeler (ör. alt kayıt silme, ebeveynin `update` iznine bağlıdır).
     *
     * @var array<string, string>
     */
    protected array $actions = [];

    /** İzinlerin ait olduğu kaynak adı (`customers`, `plans` ...). */
    abstract protected function group(): string;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'viewAny');
    }

    public function view(User $user, Model $record): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, Model $record): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->allows($user, 'delete');
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'deleteAny');
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->allows($user, 'restore');
    }

    public function restoreAny(User $user): bool
    {
        return $this->allows($user, 'restoreAny');
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $this->allows($user, 'forceDelete');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $this->allows($user, 'forceDeleteAny');
    }

    /** Sürükle-bırak sıralama kaydı değiştirmektir: kaynağın güncelleme iznine bağlıdır (tanımsız yetenek Filament'te serbest kalırdı). */
    public function reorder(User $user): bool
    {
        return $this->allows($user, 'update');
    }

    /** Kullanıcı, bu yetenek için gereken izne sahip mi? Tanımsız izin her zaman reddedilir. */
    protected function allows(User $user, string $ability): bool
    {
        return $this->can($user, $this->actions[$ability] ?? self::DEFAULT_ACTIONS[$ability]);
    }

    /** Verilen izin eylemi (`group().eylem`) kullanıcıda var mı? Tanımsız izin her zaman reddedilir. */
    protected function can(User $user, string $action): bool
    {
        $permission = Permission::tryFrom($this->group().'.'.$action);

        return $permission !== null && $user->hasPermission($permission);
    }
}
