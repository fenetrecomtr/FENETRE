<?php

namespace App\Services\Ops\Health\Checks;

use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;
use Illuminate\Database\Migrations\Migrator;

/** Çalıştırılmamış migration var mı? Dağıtım sonrası unutulan `migrate` burada yakalanır. */
final class MigrationsCheck implements HealthCheck
{
    public function __construct(private readonly Migrator $migrator) {}

    public function key(): HealthCheckKey
    {
        return HealthCheckKey::Migrations;
    }

    public function run(): HealthResult
    {
        $repository = $this->migrator->getRepository();

        if (! $repository->repositoryExists()) {
            return HealthResult::critical('repository_missing');
        }

        $files = array_keys($this->migrator->getMigrationFiles([database_path('migrations')]));
        $pending = count(array_diff($files, $repository->getRan()));

        return $pending > 0
            ? HealthResult::critical('pending', ['pending' => $pending])
            : HealthResult::ok('ok', ['pending' => 0]);
    }
}
