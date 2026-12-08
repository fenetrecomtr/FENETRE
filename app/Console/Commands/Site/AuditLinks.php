<?php

namespace App\Console\Commands\Site;

use App\Site\Audit\InternalLinkAuditor;
use Illuminate\Console\Command;

/**
 * `site:audit-links`: yayımlı sayfa/yazı/profil bloklarındaki site içi bağlantıların hedeflerini yol dizininde sınar;
 * çözülemeyen (404/410) bağlantıları listeler. Ağ isteği yapmaz. Kırık bağlantı varsa hata koduyla çıkar.
 */
class AuditLinks extends Command
{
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
        $this->components->error(__('site_ops.audit_links.found', ['count' => count($broken)]));

        return self::FAILURE;
    }
}
