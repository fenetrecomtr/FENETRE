<?php

namespace App\Console\Commands\Site;

use App\Models\Cms\FormSubmission;
use App\Models\Cms\NotFoundHit;
use App\Site\Settings\SiteSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * `site:prune`: süresi dolan site verisini temizler.
 *  - Form kayıtları: ayardaki saklama süresinden eski olanlar kalıcı silinir (KVKK; kişisel veri süresiz tutulmaz).
 *  - 404 sayacı: son görülmesi `site.not_found.retention_days` günden eski satırlar silinir.
 *  - Önbellek: sayfa deposunda süresi dolmuş dosyalar ile `cache` tablosunda süresi dolmuş satırlar silinir (anahtarlar
 *    `SeoEpoch` içerdiği için eski girdiler bir daha okunmaz ve kendiliğinden temizlenmez).
 * Sürüm geçmişi (`cms_revisions`) her kayıtta `RevisionRecorder` tarafından budandığı için burada ele alınmaz.
 */
class Prune extends Command
{
    protected $signature = 'site:prune';

    protected $description = 'Süresi dolan form kayıtlarını ve eski 404 sayaç satırlarını siler';

    public function handle(SiteSettings $settings): int
    {
        $retention = max(1, $settings->forms_retention_days ?: (int) config('site.forms.retention_days'));

        $forms = FormSubmission::withTrashed()
            ->where('created_at', '<', now()->subDays($retention))
            ->forceDelete();

        $hits = NotFoundHit::query()
            ->where('last_seen_at', '<', now()->subDays((int) config('site.not_found.retention_days')))
            ->delete();

        $this->components->info(__('site_ops.commands.pruned', ['forms' => $forms, 'hits' => $hits]));
        $this->components->info(__('site_ops.commands.pruned_cache', ['files' => $this->pruneExpiredPageFiles(), 'rows' => $this->pruneExpiredCacheRows()]));

        return self::SUCCESS;
    }

    /** Sayfa önbelleği (dosya deposu) içinde süresi dolmuş girdileri siler; her dosya 10 haneli bitiş zamanıyla başlar. */
    private function pruneExpiredPageFiles(): int
    {
        $directory = (string) config('cache.stores.page.path');
        $locks = (string) config('cache.stores.page.lock_path');
        $deleted = 0;

        if ($directory === '' || ! File::isDirectory($directory)) {
            return 0;
        }

        foreach (File::allFiles($directory) as $file) {
            if (str_starts_with($file->getPathname(), $locks)) {
                continue;
            }

            $expiresAt = (int) substr((string) File::get($file->getPathname()), 0, 10);

            if ($expiresAt < now()->getTimestamp() && File::delete($file->getPathname())) {
                $deleted++;
            }
        }

        return $deleted;
    }

    /** Veritabanı önbelleği tablosunda süresi dolmuş satırları siler (okunmayan anahtarlar kendiliğinden temizlenmez). */
    private function pruneExpiredCacheRows(): int
    {
        $store = config('cache.stores.database');

        if (config('cache.default') !== 'database' || ! is_array($store)) {
            return 0;
        }

        return DB::connection($store['connection'] ?? null)
            ->table($store['table'])
            ->where('expiration', '<=', now()->getTimestamp())
            ->delete();
    }
}
