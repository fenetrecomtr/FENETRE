<?php

namespace App\Console\Commands\Ops;

use App\Services\Ops\Deploy\DeployException;
use App\Services\Ops\Deploy\ReleaseLayout;
use App\Services\Ops\Deploy\ReleaseRoller;
use Illuminate\Console\Command;
use Illuminate\Process\Exceptions\ProcessFailedException;

/**
 * Canlı sürümü bir önceki (ya da `--to` ile belirtilen) sürüme geri alır. Veritabanına dokunmaz.
 * Sunucuda uygulama bozulduğunda `deploy/scripts/rollback.sh` aynı geçişi uygulamadan bağımsız yapar.
 */
class DeployRollback extends Command
{
    protected $signature = 'ops:deploy:rollback
        {--root= : Sürüm dizinleri kökü (varsayılan OPS_DEPLOY_ROOT)}
        {--to= : Geri dönülecek sürüm dizini (varsayılan: bir önceki)}
        {--dry-run : Hiçbir şey değiştirmeden planı gösterir}
        {--with-hooks : Geçişten sonra yapılandırılmış sunucu komutlarını çalıştırır}
        {--force : Onay sormaz}';

    protected $description = 'Canlı sürümü önceki sürüme geri alır (veritabanı geri alınmaz)';

    public function handle(ReleaseRoller $roller): int
    {
        try {
            $layout = ReleaseLayout::fromConfig($this->option('root') ?: null);
            $dryRun = (bool) $this->option('dry-run');
            $plan = $roller->rollback($layout, $this->option('to') ?: null, dryRun: true, withHooks: (bool) $this->option('with-hooks'));

            $this->components->info(__('ops_deploy.rollback.plan', ['from' => $plan['from'], 'to' => $plan['to']]));

            if ($dryRun) {
                return self::SUCCESS;
            }

            if (! $this->option('force') && ! $this->confirm(__('ops_deploy.rollback.confirm'))) {
                return self::FAILURE;
            }

            $roller->rollback($layout, $plan['to'], withHooks: (bool) $this->option('with-hooks'));
        } catch (DeployException|ProcessFailedException $exception) {
            $this->components->error($exception instanceof DeployException ? $exception->translated() : $exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(__('ops_deploy.rollback.done', ['to' => $plan['to']]));

        return self::SUCCESS;
    }
}
