<?php

namespace App\Console\Commands\Ops;

use App\Models\Ops\Deployment;
use App\Services\Ops\Deploy\DeployException;
use App\Services\Ops\Deploy\ReleaseLayout;
use Illuminate\Console\Command;

/** Canlı sürümü, diskteki sürüm dizinlerini ve son dağıtım kayıtlarını listeler. */
class DeployStatus extends Command
{
    protected $signature = 'ops:deploy:status
        {--root= : Sürüm dizinleri kökü (varsayılan OPS_DEPLOY_ROOT)}
        {--limit=10 : Listelenecek dağıtım kaydı sayısı}';

    protected $description = 'Canlı sürümü ve dağıtım geçmişini gösterir';

    public function handle(): int
    {
        try {
            $layout = ReleaseLayout::fromConfig($this->option('root') ?: null);
        } catch (DeployException $exception) {
            $this->components->error($exception->translated());

            return self::FAILURE;
        }

        $current = $layout->currentRelease();

        $this->components->info(__('ops_deploy.status.current', ['release' => $current ?? __('ops_deploy.status.none')]));

        $this->table(
            [__('ops_deploy.status.release'), __('ops_deploy.status.live')],
            array_map(fn (string $name): array => [$name, $name === $current ? '*' : ''], $layout->releases()),
        );

        $rows = Deployment::query()->latest('id')->limit(max(1, (int) $this->option('limit')))->get()
            ->map(fn (Deployment $deployment): array => [
                $deployment->version,
                $deployment->release_directory,
                $deployment->status->value,
                $deployment->started_at?->toDateTimeString() ?? '',
                $deployment->failure_stage ?? '',
            ])->all();

        $this->table(
            [__('ops_deploy.status.version'), __('ops_deploy.status.release'), __('ops_deploy.status.state'), __('ops_deploy.status.started'), __('ops_deploy.status.failure_stage')],
            $rows,
        );

        return self::SUCCESS;
    }
}
