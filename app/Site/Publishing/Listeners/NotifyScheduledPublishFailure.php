<?php

namespace App\Site\Publishing\Listeners;

use App\Auth\Permission;
use App\Models\Cms\ContentTranslation;
use App\Models\User;
use App\Site\Publishing\Events\ScheduledPublishFailed;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Zamanlanmış yayın başarısız olunca günlüğe yazar ve içeriği yayımlayabilen etkin yöneticilere panel bildirimi gönderir.
 * Aynı içerik her dakika yeniden denendiğinden bildirim, içerik başına 1 saatte bir ile sınırlıdır.
 */
final class NotifyScheduledPublishFailure
{
    public function handle(ScheduledPublishFailed $event): void
    {
        Log::warning('Zamanlanmış yayın başarısız.', [
            'translation' => $event->translation::class.'#'.$event->translation->getKey(),
            'reason' => $event->reason,
        ]);

        $key = 'site-scheduled-failed:'.$event->translation::class.':'.$event->translation->getKey();

        if (! cache()->add($key, true, now()->addHour())) {
            return;
        }

        $title = $event->translation instanceof ContentTranslation ? $event->translation->displayTitle() : '';

        $recipients = User::query()->where('is_active', true)->get()
            ->filter(static fn (User $user): bool => $user->hasPermission(Permission::CmsPagesPublish));

        foreach ($recipients as $user) {
            // Zamanlayıcı bağlamında uygulama dili ana dildir; bildirim alıcının arayüz dilinde saklanır.
            $locale = $user->preferredLocale();

            Notification::make()
                ->danger()
                ->title(__('site_ops.scheduled_failed.title', [], $locale))
                ->body(__('site_ops.scheduled_failed.body', ['title' => $title, 'reason' => $event->reason], $locale))
                ->sendToDatabase($user);
        }
    }
}
