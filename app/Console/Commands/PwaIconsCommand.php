<?php

namespace App\Console\Commands;

use App\Support\Pwa\IconStore;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pwa:icons {--prune : Geçerli sürüm dışındaki eski ikon sürümlerini siler}')]
#[Description('PWA ikon setini marka ayarlarından yeniden üretir')]
class PwaIconsCommand extends Command
{
    public function handle(IconStore $store): int
    {
        $this->components->info(trans_choice('pwa.command.generated', $store->regenerate()));

        if ($this->option('prune')) {
            $this->components->info(trans_choice('pwa.command.pruned', $store->prune()));
        }

        return self::SUCCESS;
    }
}
