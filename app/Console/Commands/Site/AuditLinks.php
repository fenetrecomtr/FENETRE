<?php

namespace App\Console\Commands\Site;

use App\Auth\Permission;
use App\Models\User;
use App\Site\Audit\InternalLinkAuditor;
use Filament\Notifications\Notification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * `site:audit-links`: yayımlı sayfa/yazı/profil bloklarındaki site içi bağlantıların hedeflerini yol dizininde sınar;
 * çözülemeyen (404/410) bağlantıları listeler. Ağ isteği yapmaz. Kırık bağlantı varsa hata koduyla çıkar; ayrıca özet
 * günlüğe yazılır ve sayfa güncelleme yetkisi olan etkin yöneticilere (alıcının dilinde) veritabanı bildirimi gider.
 */
class AuditLinks extends Command
{
    /** Aynı alıcıya iki bildirim arasındaki en kısa süre (gün); denetim haftalıktır, tekrarlar susturulur. */
    private const NOTIFY_COOLDOWN_DAYS = 6;

    protected $signature = 'site:audit-links';

    protected $description = 'Yayımlı içeriklerdeki kırık site içi bağlantıları bulur';

    public function handle(InternalLinkAuditor $auditor): int
    {
        $broken = $auditor->run();

        if ($broken === []) {
            $this->components->info(__('site_ops.audit_links.clean'));

            return self::SUCCESS;
        }

        $this->table(
            [__('site_ops.audit_links.content'), __('site_ops.audit_links.locale'), __('site_ops.audit_links.link')],
            array_map(fn (array $row): array => [$row['content'], strtoupper($row['locale']), $row['url']], $broken),
        );
        // Zamanlanmış çalıştırmada konsol çıktısı kaybolur; özet günlüğe de yazılır.
        Log::warning('site.broken_internal_links', ['count' => count($broken), 'links' => array_slice($broken, 0, 50)]);
        $this->notifyEditors(count($broken));
        $this->components->error(trans_choice('site_ops.audit_links.found', count($broken)));

        return self::FAILURE;
    }

    /** Sayfa içeriğini güncelleyebilen etkin yöneticilere bildirim gönderir; metin alıcının kendi dilindedir. */
    private function notifyEditors(int $count): void
    {
        User::query()->where('is_active', true)->get()
            ->filter(fn (User $user): bool => $user->hasPermission(Permission::CmsPagesUpdate))
            ->filter(fn (User $user): bool => Cache::add("site-audit-links:{$user->getKey()}", true, now()->addDays(self::NOTIFY_COOLDOWN_DAYS)))
            ->each(function (User $user) use ($count): void {
                $locale = $user->locale ?: config('locales.default');

                Notification::make()
                    ->title(__('site_ops.audit_links.notification_title', [], $locale))
                    ->body(__('site_ops.audit_links.notification_body', ['count' => $count], $locale))
                    ->warning()
                    ->sendToDatabase($user);
            });
    }
}
