<?php

namespace App\Policies;

use App\Models\Comms\UserNotificationPreference;
use App\Models\User;

/**
 * Yönetici bildirim tercihi (olay x kanal hücresi): kişisel veridir; yalnız sahibi görür ve değiştirir.
 * Sistem kuralında kilitli (zorunlu) hücreler tercih tablosunda hiç yer almaz, bu yüzden burada ayrıca denetlenmez.
 */
class NotificationPreferencePolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, UserNotificationPreference $preference): bool
    {
        return $this->owns($user, $preference);
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function update(User $user, UserNotificationPreference $preference): bool
    {
        return $this->owns($user, $preference);
    }

    public function delete(User $user, UserNotificationPreference $preference): bool
    {
        return $this->owns($user, $preference);
    }

    private function owns(User $user, UserNotificationPreference $preference): bool
    {
        return $user->is_active && $preference->user_id === $user->getKey();
    }
}
