<?php

namespace App\Console\Commands\Site;

use App\Site\Routing\RedirectHitCounter;
use Illuminate\Console\Command;

/** `site:flush-redirect-hits`: önbellekte biriken yönlendirme isabetlerini veritabanına yazar. */
class FlushRedirectHits extends Command
{
    protected $signature = 'site:flush-redirect-hits';

    protected $description = 'Biriken yönlendirme isabet sayaçlarını veritabanına yazar';

    public function handle(RedirectHitCounter $counter): int
    {
        $this->components->info(__('site_ops.commands.hits_flushed', ['count' => $counter->flush()]));

        return self::SUCCESS;
    }
}
