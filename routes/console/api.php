<?php

use App\Models\Api\ApiRequestLog;
use App\Models\Api\WebhookDelivery;
use App\Services\Api\OpenApiBuilder;
use App\Services\Webhooks\WebhookRetention;
use App\Services\Webhooks\WebhookStaleRecovery;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;

/*
| Genel API ve webhook: OpenAPI belgesini dosyaya yazma ve saklama süresi dolan kayıtların temizliği.
*/

Artisan::command('api:openapi {path? : Çıktı dosyası (varsayılan: storage/app/openapi.json)}', function (OpenApiBuilder $builder): int {
    $argument = $this->argument('path');
    $path = is_string($argument) && $argument !== '' ? $argument : storage_path('app/openapi.json');
    File::ensureDirectoryExists(dirname($path));
    File::put($path, json_encode($builder->build(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");

    $this->components->info(__('api.console.openapi_written', ['path' => $path]));

    return Command::SUCCESS;
})->purpose('Genel API için OpenAPI 3.1 belgesini dosyaya yazar');

Artisan::command('api:prune', function (WebhookRetention $retention): int {
    $logs = (new ApiRequestLog)->pruneAll();
    (new WebhookDelivery)->pruneAll();

    $this->components->info(__('api.console.prune_done', ['logs' => $logs, 'payloads' => $retention->scrubPayloads()]));

    return Command::SUCCESS;
})->purpose('Saklama süresi dolan API günlüğünü, webhook teslimatlarını ve webhook yüklerini temizler');

Artisan::command('webhooks:recover-stale', function (WebhookStaleRecovery $recovery): int {
    $this->components->info(trans_choice('api.console.recover_done', $recovery->recover()));

    return Command::SUCCESS;
})->purpose('Kuyruktan kaybolan bekleyen ve yeniden denenecek webhook teslimatlarını yeniden kuyruğa alır');

Schedule::command('webhooks:recover-stale')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('api:prune')->dailyAt('03:45')->withoutOverlapping();
