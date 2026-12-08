<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\SeoTextFile;
use App\Models\User;

/**
 * GEO/arama motoru metin dosyaları. Düzenleme `geo_files.manage` ister; sabotaja açık dosyalar
 * (robots, security, ads, app-ads) ayrıca `geo_files.manage_critical` ister. Yalnızca özel dosyalar silinir.
 */
class SeoTextFilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::GeoFilesView);
    }

    public function view(User $user, SeoTextFile $file): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::GeoFilesManage);
    }

    public function update(User $user, SeoTextFile $file): bool
    {
        if (! $user->hasPermission(Permission::GeoFilesManage)) {
            return false;
        }

        return ! $file->key->isCritical() || $user->hasPermission(Permission::GeoFilesManageCritical);
    }

    public function delete(User $user, SeoTextFile $file): bool
    {
        return ! $file->key->isFixed() && $this->update($user, $file);
    }
}
