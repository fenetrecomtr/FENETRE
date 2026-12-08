<?php

namespace App\Services\Comms\Digest;

use App\Models\Comms\UserNotificationPreference;
use App\Models\User;
use App\Settings\NotificationSettings;

/**
 * Kullanıcının günlük özeti seçip seçmediği. Kayıt `comms_user_preferences` içinde `event='*'`, `channel='digest'`
 * satırıdır (`users` tablosuna sütun eklenmez); satır yoksa kullanıcı özeti seçmemiştir.
 */
class DigestPreference
{
    public const EVENT = '*';

    public const CHANNEL = 'digest';

    /** Özet sistemde açık VE kullanıcı seçmiş mi (anında e-posta ancak o zaman özete kayar). */
    public function applies(User $user): bool
    {
        return app(NotificationSettings::class)->digest_enabled && $this->isOptedIn($user);
    }

    public function isOptedIn(User $user): bool
    {
        return UserNotificationPreference::query()
            ->where(['user_id' => $user->getKey(), 'event' => self::EVENT, 'channel' => self::CHANNEL, 'is_enabled' => true])
            ->exists();
    }

    /** Seçimi kaydeder; kapatmak satırı siler (varsayılan zaten "seçilmedi"dir, tabloda boş satır birikmez). */
    public function set(User $user, bool $enabled): void
    {
        $key = ['user_id' => $user->getKey(), 'event' => self::EVENT, 'channel' => self::CHANNEL];

        if ($enabled) {
            UserNotificationPreference::query()->updateOrCreate($key, ['is_enabled' => true]);

            return;
        }

        UserNotificationPreference::query()->where($key)->delete();
    }
}
