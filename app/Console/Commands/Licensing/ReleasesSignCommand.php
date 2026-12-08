<?php

namespace App\Console\Commands\Licensing;

use App\Models\LicenseRelease;
use App\Services\Licensing\Release\OfflineReleaseSignature;
use App\Services\Licensing\Release\ReleaseException;
use Illuminate\Console\Command;

/**
 * Taslak sürümün ÇEVRİMDIŞI imzasını kaydeder. İmza, operatörün çevrimdışı tuttuğu sürüm anahtarıyla başka bir
 * makinede atılır (`--message` ile imzalanacak ileti basılır); sunucu yalnız genel anahtarla doğrular.
 */
final class ReleasesSignCommand extends Command
{
    protected $signature = 'licensing:releases:sign
        {version : Sürüm numarası}
        {signature? : Base64 imza dosyasının yolu}
        {--message : İmzalanacak iletiyi (sürüm + SHA-256) basar ve çıkar}';

    protected $description = 'Taslak sürüme çevrimdışı sürüm anahtarıyla atılmış imzayı doğrulayıp kaydeder';

    public function handle(OfflineReleaseSignature $offline): int
    {
        $release = LicenseRelease::query()->where('version', (string) $this->argument('version'))->first();

        if ($release === null || $release->sha256 === null) {
            $this->error(__('license_releases.errors.release_not_found'));

            return self::FAILURE;
        }

        if ($this->option('message')) {
            $this->line(OfflineReleaseSignature::message($release->version, $release->sha256));

            return self::SUCCESS;
        }

        $path = (string) $this->argument('signature');
        $signature = is_file($path) && is_readable($path) ? (string) file_get_contents($path) : '';

        try {
            $offline->attach($release, $signature);
        } catch (ReleaseException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(__('license_releases.commands.offline_signed', ['version' => $release->version]));

        return self::SUCCESS;
    }
}
