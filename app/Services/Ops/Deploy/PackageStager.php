<?php

namespace App\Services\Ops\Deploy;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * Paket için temiz bir derleme dizini hazırlar: çalışma ağacından yalnız paketlenecek kaynak dosyaları kopyalar,
 * üretim bağımlılıklarını (`composer install --no-dev`) kurar ve ön yüz varlıklarını (`npm ci` + `npm run build`)
 * derler. Böylece paket, geliştirme makinesindeki dev bağımlılıklarından ve eski derleme çıktılarından bağımsız olur.
 *
 * `auth.json` (özel Composer deposu kimlik bilgisi) yalnız kurulum süresince staging dizinine kopyalanır, kurulumdan
 * hemen sonra silinir ve pakete asla girmez.
 */
class PackageStager
{
    /**
     * Derleme girdisi olarak KOPYALANMAYAN yollar: bağımlılıklar ve derleme çıktısı staging içinde yeniden üretilir;
     * sırlar, çalışma zamanı verisi, testler ve önceki paketler hiç kopyalanmaz. (`package.json` gibi derleme dosyaları
     * kopyalanır; son pakette `export_ignore` bunları yine dışarıda bırakır.)
     */
    private const NOT_COPIED = [
        'vendor', 'public/build', 'node_modules', '.git', '.env', '.env.*', 'storage', 'bootstrap/cache', 'public/hot',
        'public/storage', 'dist', 'e2e', 'tests', 'deploy', 'test-results', 'playwright-report', 'auth.json',
        '.claude', '.cursor', '.idea', '.vscode', '.DS_Store', '.run', '*.log', '*.sql', '*.sql.gz', '*.tar.gz', '*.pem', '*.key',
    ];

    /**
     * Staging dizinini üretir ve yolunu döndürür. Çağıran, işi bitince `cleanup` çağırmalıdır.
     *
     * @throws DeployException kurulum ya da derleme başarısızsa
     */
    public function stage(string $source): string
    {
        $source = rtrim($source, '/');
        $staging = sys_get_temp_dir().'/package-stage-'.bin2hex(random_bytes(6));

        if (! mkdir($staging, 0o700, true) && ! is_dir($staging)) {
            throw DeployException::because('staging_directory_failed');
        }

        try {
            $this->copySources($source, $staging);
            $this->install($source, $staging);
        } catch (Throwable $exception) {
            // Zaman aşımı (ProcessTimedOutException) ve dosya hataları da DeployException olmadığından burada yakalanır.
            $this->cleanup($staging);

            throw $exception;
        }

        return $staging;
    }

    public function cleanup(string $staging): void
    {
        if (str_starts_with(basename($staging), 'package-stage-')) {
            File::deleteDirectory($staging);
        }
    }

    /** Derleme girdisi olan kaynak dosyaları kopyalar (bağımlılık, sır ve çalışma zamanı dosyaları hariç). */
    private function copySources(string $source, string $staging): void
    {
        $selector = new PackageBuilder(new PackageFilter(self::NOT_COPIED, ['.env.example']), []);

        foreach ($selector->select($source) as $path) {
            $target = $staging.'/'.$path;

            if (! is_dir(dirname($target)) && ! mkdir(dirname($target), 0o755, true) && ! is_dir(dirname($target))) {
                throw DeployException::because('staging_path_failed', ['path' => $path]);
            }

            if (! copy($source.'/'.$path, $target)) {
                throw DeployException::because('staging_copy_failed', ['path' => $path]);
            }
        }
    }

    /** Üretim bağımlılıklarını kurar ve varlıkları derler. */
    private function install(string $source, string $staging): void
    {
        $auth = $source.'/auth.json';
        $copiedAuth = false;

        if (is_file($auth)) {
            copy($auth, $staging.'/auth.json');
            chmod($staging.'/auth.json', 0o600);
            $copiedAuth = true;
        }

        try {
            // Betikler çalıştırılmaz: uygulama anahtarı/veritabanı olmadan açılış denemesi yapılmaz; keşif sunucuda olur.
            $this->run(['composer', 'install', '--no-dev', '--no-interaction', '--no-scripts', '--prefer-dist', '--optimize-autoloader'], $staging, 'composer');
            $this->run(['npm', 'ci', '--ignore-scripts', '--no-audit', '--no-fund'], $staging, 'npm ci');
            $this->run(['npm', 'run', 'build'], $staging, 'npm run build');
        } finally {
            if ($copiedAuth) {
                @unlink($staging.'/auth.json');
            }

            File::deleteDirectory($staging.'/node_modules');
        }
    }

    /** @param  list<string>  $command */
    private function run(array $command, string $directory, string $label): void
    {
        $result = Process::path($directory)->timeout(1800)->run($command);

        if (! $result->successful()) {
            throw DeployException::because('staging_step_failed', ['step' => $label]);
        }
    }
}
