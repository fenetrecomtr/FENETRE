<?php

namespace App\Console\Commands\Ops;

use App\Services\Ops\Deploy\DeployException;
use App\Services\Ops\Deploy\DeploymentRecorder;
use App\Services\Ops\Deploy\DeploymentStatus;
use Illuminate\Console\Command;

/** Sunucu betiklerinin dağıtım aşamalarını `deployments` tablosuna yazma noktası. */
class DeployRecord extends Command
{
    protected $signature = 'ops:deploy:record
        {--status= : started | succeeded | failed | rolled_back}
        {--release= : Sürüm dizini adı (release-YYYYMMDDHHMMSS)}
        {--release-version= : Sürüm numarası (started için zorunlu)}
        {--sha= : Git SHA}
        {--package-sha256= : Paketin SHA-256 özeti}
        {--migrations= : Çalışan migration sayısı}
        {--failure-stage= : Başarısız aşama (preflight, migrate, smoke ...)}
        {--notes= : Kısa not (en çok 500 karakter)}';

    protected $description = 'Dağıtım aşamasını deployments tablosuna kaydeder (sunucu betikleri için)';

    public function handle(DeploymentRecorder $recorder): int
    {
        $status = DeploymentStatus::tryFrom((string) $this->option('status'));

        if ($status === null) {
            $this->components->error(__('ops_deploy.record.invalid_status'));

            return self::INVALID;
        }

        try {
            $deployment = $recorder->record($status, (string) $this->option('release'), [
                'version' => $this->option('release-version'),
                'git_sha' => $this->option('sha'),
                'package_sha256' => $this->option('package-sha256'),
                'migrations_ran' => $this->option('migrations') === null ? null : (int) $this->option('migrations'),
                'failure_stage' => $this->option('failure-stage'),
                'notes' => $this->option('notes'),
            ]);
        } catch (DeployException $exception) {
            $this->components->error($exception->translated());

            return self::FAILURE;
        }

        $this->line($deployment->public_id);

        return self::SUCCESS;
    }
}
