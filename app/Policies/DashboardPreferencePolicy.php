<?php

namespace App\Policies;

use App\Models\Dashboard\DashboardPreference;
use App\Models\User;

/**
 * Kontrol paneli görünüm tercihi: kişisel veridir; yalnız sahibi görür, değiştirir ve siler. Listeleme yoktur
 * (başkasının tercihine erişim yolu açılmaz). Bileşen/yerleşim yetkisi ayrıca `dashboard.customize` iznine bağlıdır
 * (bkz. `DashboardPreferenceRepository`); bu politika yalnız SAHİPLİK kapısıdır.
 */
class DashboardPreferencePolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, DashboardPreference $preference): bool
    {
        return $this->owns($user, $preference);
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function update(User $user, DashboardPreference $preference): bool
    {
        return $this->owns($user, $preference);
    }

    public function delete(User $user, DashboardPreference $preference): bool
    {
        return $this->owns($user, $preference);
    }

    private function owns(User $user, DashboardPreference $preference): bool
    {
        return $user->is_active && $preference->user_id === $user->getKey();
    }
}
