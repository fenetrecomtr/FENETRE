<?php

namespace App\Console\Commands\Ops;

use App\Services\Ops\Deploy\DeployException;
use App\Services\Ops\Deploy\PackageBuilder;
use App\Services\Ops\Deploy\PackageFilter;
use App\Services\Ops\Deploy\PackageStager;
use Illuminate\Console\Command;

/**
 * Dağıtım paketini üretir: yönetim/geliştirme dosyaları, .md, testler ve sırlar hariç (`.gitattributes`
 * export-ignore listesiyle aynı kurallar). Kaynakta geliştirme bağımlılığı varsa paket reddedilir; tek doğru yol
 * `--staging` (temiz kopyada `--no-dev` kurulum ve derleme). `--dry-run` yalnız girecek dosyaları sayar/listeler.
 */
class DeployPackage extends Command
{
    protected $signature = 'ops:package
        {--source= : Paketlenecek dizin (varsayılan proje kökü; vendor ve public/build hazır olmalıdır)}
        {--output= : Çıktı dizini (varsayılan dist/)}
        {--release-version= : Sürüm numarası (varsayılan VERSION dosyası)}
        {--sha= : Git SHA (manifeste yazılır)}
        {--staging : Temiz bir kopyada `composer install --no-dev` + `npm ci && npm run build` yapıp o kopyayı paketler (önerilen yol)}
        {--dry-run : Arşiv üretmez; yalnız seçilen dosyaları özetler}
        {--list : --dry-run ile birlikte her dosyayı yazar}';

    protected $description = 'Yasak dosyalar olmadan dağıtım paketi (.tar.gz + SHA-256) üretir';

    public function handle(): int
    {
        $source = (string) ($this->option('source') ?: base_path());
        $builder = new PackageBuilder(new PackageFilter);
        $stager = new PackageStager;

        try {
            if ($this->option('dry-run')) {
                $files = $builder->select($source);

                if ($this->option('list')) {
                    $this->line(implode(PHP_EOL, $files));
                }

                $this->components->info(__('ops_deploy.package.dry_run', ['count' => count($files)]));

                $development = $builder->developmentPackages($source);

                if ($development !== []) {
                    $this->components->warn(__('ops_deploy.package.dev_dependencies', ['count' => count($development)]));
                }

                return self::SUCCESS;
            }

            $staging = null;

            if ($this->option('staging')) {
                $staging = $stager->stage($source);
                $source = $staging;
            }

            try {
                $result = $builder->build(
                    $source,
                    (string) ($this->option('output') ?: base_path((string) config('ops.deploy.package_directory'))),
                    (string) ($this->option('release-version') ?: config('version.current')),
                    $this->option('sha') ?: null,
                );
            } finally {
                if ($staging !== null) {
                    $stager->cleanup($staging);
                }
            }
        } catch (DeployException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(__('ops_deploy.package.built', ['count' => $result['files']]));
        $this->line($result['archive']);
        $this->line($result['sha256']);

        return self::SUCCESS;
    }
}
