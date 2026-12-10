<?php

namespace App\Console\Commands\Site;

use App\Site\Rendering\Cache\PageCache;
use App\Support\Cms\SeedArtRefresh;
use App\Support\Cms\SeedCompareRows;
use App\Support\Cms\SeedLinkRefresh;
use App\Support\Cms\SeedPageRefresh;
use App\Support\Cms\SeedPlanSummaries;
use Illuminate\Console\Command;

/**
 * `site:seed-refresh`: önceki tohum sürümünden kalan içeriği yeniler (eski çizimler, dokunulmamış ana sayfa, ERP, CRM,
 * Hakkımızda ve yasal sayfalar, fiyat tablosu metinleri, boş plan özetleri, eksik karşılaştırma satırları, eski adres şemasından kalan bağlantılar). Varsayılan kuru çalıştırmadır; `--apply` ile uygular. Editörün
 * değiştirdiği içeriğe ve yüklediği dosyaya dokunmaz; ikinci çalıştırmada yapılacak iş kalmaz.
 */
class RefreshSeedContent extends Command
{
    protected $signature = 'site:seed-refresh {--apply : Planı uygular (verilmezse yalnız plan gösterilir)}';

    protected $description = 'Eski tohum görsellerini ve dokunulmamış tohum sayfalarını yeniler (varsayılan: deneme çalıştırması)';

    public function handle(SeedArtRefresh $art, SeedPageRefresh $pages, SeedPlanSummaries $plans, SeedCompareRows $matrix, SeedLinkRefresh $links, PageCache $pageCache): int
    {
        $apply = (bool) $this->option('apply');
        $rows = [];

        // Sıra önemlidir: görseller önce güncel adlarına taşınır, böylece yeni sayfa bileşimi aynı kayıtları bulur.
        foreach ([
            'art' => fn (): array => $art->run($apply),
            'page' => fn (): array => $pages->compositions($apply),
            'legal' => fn (): array => $pages->legal($apply),
            'pricing' => fn (): array => $pages->pricing($apply),
            'plan' => fn (): array => $plans->fill($apply),
            'matrix' => fn (): array => $matrix->fill($apply),
            'link' => fn (): array => $links->run($apply),
        ] as $kind => $step) {
            foreach ($step() as $target) {
                $rows[] = [__('cms_seed_catalog.refresh.'.$kind), $target];
            }
        }

        if ($rows === []) {
            $this->components->info(__('cms_seed_catalog.refresh.nothing'));

            return self::SUCCESS;
        }

        $this->table([__('cms_seed_catalog.refresh.kind'), __('cms_seed_catalog.refresh.target')], $rows);

        if ($apply) {
            $pageCache->flush();
        }

        $this->components->info(trans_choice('cms_seed_catalog.refresh.'.($apply ? 'applied' : 'dry_run'), count($rows)));

        return self::SUCCESS;
    }
}
