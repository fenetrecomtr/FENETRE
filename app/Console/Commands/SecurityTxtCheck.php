<?php

namespace App\Console\Commands;

use App\Auth\Permission;
use App\Models\SeoTextFile;
use App\Models\User;
use App\Support\Seo\Enums\TextFileKey;
use App\Support\Seo\Geo\SecurityTxtExpiry;
use Filament\Notifications\Notification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * security.txt `Expires` tarihini denetler (günlük zamanlanır, bkz. routes/console.php).
 * Süre 30 günden yakınsa veya dolmuşsa etkin yöneticilere veritabanı bildirimi gönderir (alıcının dilinde); süresi dolmuş dosya
 * zaten yayımlanmaz (TextFileController 404 döner).
 */
#[Signature('security-txt:check')]
#[Description('security.txt Expires tarihini denetler ve süre dolmak üzereyse yöneticilere bildirim gönderir')]
class SecurityTxtCheck extends Command
{
    /** Aynı durum için hatırlatmalar arasındaki gün sayısı. */
    private const REMINDER_DAYS = 7;

    public function handle(SecurityTxtExpiry $expiry): int
    {
        $enabled = SeoTextFile::query()->where('key', TextFileKey::Security->value)->where('is_enabled', true)->exists();

        if (! $enabled) {
            $this->components->info(__('seo_alerts.command.disabled'));

            return self::SUCCESS;
        }

        if (! $expiry->isDueSoon()) {
            $this->components->info(__('seo_alerts.command.ok'));

            return self::SUCCESS;
        }

        $expired = $expiry->isExpired();
        $recipients = User::query()->where('is_active', true)->get()
            ->filter(fn (User $user): bool => $user->hasPermission(Permission::SettingsSeoManageCritical));

        // Günlük çalıştığı için aynı bitiş tarihi ve durum için alıcıya haftada en çok bir bildirim gider.
        $stateKey = ($expired ? 'expired' : 'soon').':'.($expiry->expiresAt()?->toDateString() ?? 'none');

        foreach ($recipients as $user) {
            if (Cache::add("security-txt-check:{$user->getKey()}:{$stateKey}", true, now()->addDays(self::REMINDER_DAYS))) {
                $this->notify($user, $expiry, $expired);
            }
        }

        $this->components->warn($expired
            ? trans_choice('seo_alerts.command.notified_expired', $recipients->count())
            : trans_choice('seo_alerts.command.notified_soon', $recipients->count()));

        return self::SUCCESS;
    }

    /** Bildirim metni alıcının kendi dilinde yazılır. */
    private function notify(User $user, SecurityTxtExpiry $expiry, bool $expired): void
    {
        $locale = $user->locale ?: config('locales.default');
        $date = $expiry->expiresAt()?->settings(['locale' => $locale])->isoFormat('LL') ?? '-';

        $notification = Notification::make()
            ->title($expired ? __('seo_alerts.security_expiry.expired.title', [], $locale) : __('seo_alerts.security_expiry.soon.title', [], $locale))
            ->body($expired ? __('seo_alerts.security_expiry.expired.body', ['date' => $date], $locale) : __('seo_alerts.security_expiry.soon.body', ['date' => $date], $locale));

        ($expired ? $notification->danger() : $notification->warning())->sendToDatabase($user);
    }
}
