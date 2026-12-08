<?php

namespace App\Console\Commands\Licensing;

use App\Models\LicenseRelease;
use App\Services\Licensing\Release\ReleaseException;
use App\Services\Licensing\Release\ReleasePublisher;
use Illuminate\Console\Command;

/** Yayındaki sürümü geri çeker; verilmiş indirme bağlantıları paket ucunda düşer. */
final class ReleasesWithdrawCommand extends Command
{
    protected $signature = 'licensing:releases:withdraw
        {version : Geri çekilecek sürüm}
        {--reason= : Geri çekme nedeni (zorunlu)}';

    protected $description = 'Yayındaki sürümü geri çeker';

    public function handle(ReleasePublisher $publisher): int
    {
        $release = LicenseRelease::query()->where('version', (string) $this->argument('version'))->first();

        if ($release === null) {
            $this->error(__('license_releases.errors.release_not_found'));

            return self::FAILURE;
        }

        try {
            $publisher->withdraw($release, (string) $this->option('reason'));
        } catch (ReleaseException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(__('license_releases.commands.withdrawn', ['version' => $release->version]));

        return self::SUCCESS;
    }
}
