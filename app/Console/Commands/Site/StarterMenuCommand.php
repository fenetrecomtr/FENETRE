<?php

namespace App\Console\Commands\Site;

use App\Site\Rendering\Chrome\StarterMenu;
use Illuminate\Console\Command;

/**
 * `site:starter-menu`: boş üst menüye başlangıç ağacını kurar (kurulu veritabanları için; temiz kurulum bunu tohumlamada alır).
 * Yazmak için açık `--apply` bayrağı gerekir; dolu menüye hiçbir koşulda dokunulmaz.
 */
class StarterMenuCommand extends Command
{
    protected $signature = 'site:starter-menu {--apply : Ağacı gerçekten kur (verilmezse yalnız durum yazılır)}';

    protected $description = 'Boş üst menüye başlangıç menü ağacını kurar';

    public function handle(StarterMenu $menu): int
    {
        if (! $menu->isNeeded()) {
            $this->components->info(__('site.commands.starter_menu_filled'));

            return self::SUCCESS;
        }

        if (! $this->option('apply')) {
            $this->components->warn(__('site.commands.starter_menu_dry'));

            return self::SUCCESS;
        }

        $added = $menu->install();

        $added === 0
            ? $this->components->warn(__('site.commands.starter_menu_unavailable'))
            : $this->components->info(__('site.commands.starter_menu_installed', ['count' => $added]));

        return self::SUCCESS;
    }
}
