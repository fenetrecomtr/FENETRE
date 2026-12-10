<?php

namespace App\Console\Commands\Site;

use App\Site\Routing\SiteRouteRegistrar;
use Illuminate\Console\Command;

/**
 * `site:routes-rebuild`: yol dizinini (`site_routes`) yayımlı içerikten sıfırdan kurar. Dizin türetilmiş bir endekstir;
 * tutarsızlaşırsa (elle veritabanı müdahalesi, içe aktarma) bu komut onarır. Tarihçe (301) satırları korunur.
 */
class RoutesRebuild extends Command
{
    protected $signature = 'site:routes-rebuild';

    protected $description = 'Site yol dizinini yayımlı içerikten yeniden kurar (tarihçe satırları korunur)';

    public function handle(SiteRouteRegistrar $routes): int
    {
        $this->components->info(trans_choice('site_routes.commands.routes_rebuilt', $routes->rebuild()));

        return self::SUCCESS;
    }
}
