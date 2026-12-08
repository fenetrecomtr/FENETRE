<?php

namespace App\Console\Commands\Licensing;

use App\Models\LicenseRelease;
use App\Services\Licensing\Release\ReleaseException;
use App\Services\Licensing\Release\ReleasePublisher;
use Illuminate\Console\Command;

/** Taslak sürümü yayımlar: özet yeniden doğrulanır, paket etkin imza anahtarıyla imzalanır. */
final class ReleasesPublishCommand extends Command
{
    protected $signature = 'licensing:releases:publish {version : Yayımlanacak sürüm}';

    protected $description = 'Taslak sürümü imzalayıp yayımlar';

    public function handle(ReleasePublisher $publisher): int
    {
        $release = LicenseRelease::query()->where('version', (string) $this->argument('version'))->first();

        if ($release === null) {
            $this->error(__('license_releases.errors.release_not_found'));

            return self::FAILURE;
        }

        try {
            $publisher->publish($release);
        } catch (ReleaseException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(__('license_releases.commands.published', ['version' => $release->version]));

        return self::SUCCESS;
    }
}
