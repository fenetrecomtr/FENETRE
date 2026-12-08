<?php

namespace Database\Seeders\Comms;

use App\Services\Comms\NotificationRuleSynchronizer;
use App\Services\Comms\TemplateSynchronizer;
use Illuminate\Database\Seeder;

/**
 * İletişim katmanının başlangıç verisi: olay kataloğundan bildirim şablonları (5 dil) ve bildirim matrisi.
 * Yeniden çalıştırılabilir; özelleştirilmiş şablonlara ve matristeki değişikliklere dokunmaz.
 */
class CommsSeeder extends Seeder
{
    public function run(TemplateSynchronizer $templates, NotificationRuleSynchronizer $rules): void
    {
        $templates->sync();
        $rules->sync();
    }
}
