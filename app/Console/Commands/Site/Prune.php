<?php

namespace App\Console\Commands\Site;

use App\Models\Cms\FormSubmission;
use App\Models\Cms\NotFoundHit;
use App\Site\Settings\SiteSettings;
use Illuminate\Console\Command;

/**
 * `site:prune`: süresi dolan site verisini temizler.
 *  - Form kayıtları: ayardaki saklama süresinden eski olanlar kalıcı silinir (KVKK; kişisel veri süresiz tutulmaz).
 *  - 404 sayacı: son görülmesi `site.not_found.retention_days` günden eski satırlar silinir.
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

        return self::SUCCESS;
    }
}
