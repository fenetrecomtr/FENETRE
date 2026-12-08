<?php

namespace App\Console\Commands\Site;

use App\Site\Publishing\ScheduledPublisher;
use Illuminate\Console\Command;

/**
 * `site:publish-scheduled`: zamanı gelen zamanlanmış sayfa, yazı ve katalog profili çevirilerini yayına alır.
 * Zamanlayıcı her dakika çalıştırır; tek içeriğin hatası diğerlerini durdurmaz ve yöneticilere bildirilir.
 */
class PublishScheduled extends Command
{
    protected $signature = 'site:publish-scheduled';

    protected $description = 'Zamanı gelen zamanlanmış içerikleri yayımlar';

    public function handle(ScheduledPublisher $publisher): int
    {
        $result = $publisher->run();

        if ($result['published'] > 0 || $result['failed'] > 0) {
            $this->components->info(__('site_ops.commands.published', $result));
        }

        return $result['failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
