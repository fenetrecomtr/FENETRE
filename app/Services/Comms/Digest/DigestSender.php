<?php

namespace App\Services\Comms\Digest;

use App\Enums\Comms\NotificationEvent;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\Comms\NotificationDispatcher;
use App\Settings\NotificationSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Günlük özet e-postasını gönderir. Zamanlayıcı sık çalışır; bu sınıf günde bir kez, ayarlı saatten sonra gönderir
 * (gün başına önbellek işareti + kullanıcı başına tekilleştirme anahtarı: tekrar çalışma çift e-posta üretmez).
 */
class DigestSender
{
    /** Özet penceresi: son bu kadar saatin kayıtları. */
    private const WINDOW_HOURS = 24;

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
        private readonly DigestBuilder $builder,
    ) {}

    /** @return int Gönderilen özet sayısı (zamanı gelmediyse ya da özet kapalıysa 0) */
    public function sendDue(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now('UTC');
        $settings = app(NotificationSettings::class);

        if (! $settings->digest_enabled || $now->format('H:i') < $settings->digest_send_at) {
            return 0;
        }

        // `add` atomiktir: aynı gün ikinci çalışma 0 döner ve hiçbir şey göndermez.
        if (! Cache::add('comms.digest.sent.'.$now->toDateString(), true, $now->endOfDay()->addHour())) {
            return 0;
        }

        $since = $now->subHours(self::WINDOW_HOURS);
        $sent = 0;

        User::query()
            ->where('is_active', true)
            ->whereIn('role', [UserRole::Owner, UserRole::Admin])
            ->whereIn('id', fn ($query) => $query->select('user_id')->from('comms_user_preferences')
                ->where(['event' => DigestPreference::EVENT, 'channel' => DigestPreference::CHANNEL, 'is_enabled' => true]))
            ->each(function (User $user) use ($since, $now, &$sent): void {
                $digest = $this->builder->build($user, $since);

                if ($digest === null) {
                    return;
                }

                $this->dispatcher->dispatch(NotificationEvent::SystemDigestDaily, [
                    'recipients' => [$user],
                    'subject' => $user,
                    'dedupe' => 'digest-'.$user->getKey().'-'.$now->toDateString(),
                    'data' => ['digest.count' => $digest['count'], 'digest.items' => $digest['items']],
                ]);
                $sent++;
            });

        return $sent;
    }
}
