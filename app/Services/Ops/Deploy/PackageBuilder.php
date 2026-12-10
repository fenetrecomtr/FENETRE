<?php

namespace App\Services\Ops\Deploy;

use FilesystemIterator;
use Illuminate\Support\Facades\Process;
use Phar;
use PharData;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Dağıtım paketini (`.tar.gz`) üretir. Hangi dosyaların girdiği `PackageFilter` ile belirlenir; üretilen arşiv
 * ayrıca ikinci kez denetlenir (`audit`) ve yasak bir yol bulunursa paket silinip işlem hata ile biter.
 */
class PackageBuilder
{
    public const MANIFEST = '.release-manifest.json';

    /**
     * @param  list<string>|null  $runtimeRoots  Pakete girebilecek üst düzey girdiler (izin listesi). Verilmezse
     *                                           `ops.deploy.package_roots`; boş liste = kısıt yok (yalnız derleme
     *                                           girdisi kopyalayan staging seçicisi için).
     */
    public function __construct(private readonly PackageFilter $filter, private readonly ?array $runtimeRoots = null) {}

    /**
     * Kaynak ağaçta bulunan geliştirme bağımlılıkları: Composer'ın `dev-package-names` listesi ve yasak paket
     * dizinleri (`ops.deploy.forbidden_vendor_packages`). Boş liste = üretim paketi için uygun.
     *
     * @return list<string>
     */
    public function developmentPackages(string $source): array
    {
        $source = rtrim($source, '/');
        $found = [];
        $installed = $source.'/vendor/composer/installed.json';

        if (is_file($installed)) {
            $data = json_decode((string) file_get_contents($installed), true);
            $dev = is_array($data) ? (array) ($data['dev-package-names'] ?? []) : [];
            $present = is_array($data) ? array_column((array) ($data['packages'] ?? []), 'name') : [];
            $found = array_values(array_intersect($dev, $present));
        }

        foreach ((array) config('ops.deploy.forbidden_vendor_packages') as $package) {
            if (is_dir($source.'/vendor/'.$package)) {
                $found[] = (string) $package;
            }
        }

        $found = array_values(array_unique($found));
        sort($found);

        return $found;
    }

    /**
     * Pakete girecek dosyalar (kökten göreli, sıralı). Sembolik bağlar izlenmez ve pakete girmez.
     *
     * @return list<string>
     */
    public function select(string $source): array
    {
        $source = rtrim($source, '/');

        if (! is_dir($source)) {
            throw DeployException::because('source_missing', ['path' => $source]);
        }

        $directory = new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS | FilesystemIterator::UNIX_PATHS);
        $roots = $this->runtimeRoots ?? array_values(array_filter((array) config('ops.deploy.package_roots'), 'is_string'));

        $files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
            $directory,
            fn (\SplFileInfo $item): bool => ! $item->isLink()
                && $this->isAllowedRoot($roots, substr($item->getPathname(), strlen($source) + 1))
                && ! $this->filter->excludes(substr($item->getPathname(), strlen($source) + 1)),
        ));

        $selected = [];

        foreach ($files as $file) {
            $selected[] = substr($file->getPathname(), strlen($source) + 1);
        }

        sort($selected);

        return $selected;
    }

    /**
     * Üst düzey girdi izin listesinde mi? Kök dizindeki tanımsız bir dosya (ör. yanlışlıkla bırakılmış çöp) süzgeç
     * kuralları ne olursa olsun pakete giremez; alt yollar üst düzey girdinin kararına uyar.
     *
     * @param  list<string>  $roots
     */
    private function isAllowedRoot(array $roots, string $relativePath): bool
    {
        return $roots === [] || str_contains($relativePath, '/') || in_array($relativePath, $roots, true);
    }

    /**
     * Paketi üretir ve SHA-256 özet dosyasını yanına yazar.
     *
     * @return array{archive: string, checksum_file: string, sha256: string, files: int}
     */
    public function build(string $source, string $outputDirectory, string $version, ?string $gitSha = null): array
    {
        $source = rtrim($source, '/');
        $development = $this->developmentPackages($source);

        if ($development !== []) {
            throw DeployException::because('dev_dependencies', ['packages' => implode(', ', array_slice($development, 0, 5))]);
        }

        $files = $this->select($source);

        if (! is_dir($outputDirectory) && ! mkdir($outputDirectory, 0o755, true) && ! is_dir($outputDirectory)) {
            throw DeployException::because('output_directory_failed');
        }

        $base = rtrim($outputDirectory, '/').'/release-'.now()->format('YmdHis');
        $archive = $base.'.tar.gz';
        $manifest = $this->manifest($source, $version, $gitSha, count($files));

        if (! $this->archiveWithSystemTar($source, $files, $manifest, $base)) {
            $this->archiveWithPhar($source, $files, $manifest, $base);
        }

        $violations = $this->audit($this->listArchive($archive));

        if ($violations !== []) {
            @unlink($archive);

            throw DeployException::because('forbidden_files', ['files' => implode(', ', array_slice($violations, 0, 5))]);
        }

        $sha256 = hash_file('sha256', $archive);
        $checksumFile = $archive.'.sha256';
        file_put_contents($checksumFile, $sha256.'  '.basename($archive).PHP_EOL);

        return ['archive' => $archive, 'checksum_file' => $checksumFile, 'sha256' => (string) $sha256, 'files' => count($files)];
    }

    /**
     * Verilen yol listesindeki yasak girdiler (boş liste = temiz). Manifest dosyası her zaman serbesttir.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    public function audit(array $paths): array
    {
        return array_values(array_filter(
            $paths,
            fn (string $path): bool => $path !== self::MANIFEST && $this->filter->excludes($path),
        ));
    }

    /**
     * Sistem `tar`ı ile arşivler (binlerce dosyada PharData'dan kat kat hızlıdır). `tar` yoksa ya da başarısız olursa
     * false döner ve çağıran PharData yoluna düşer; yarım çıktı silinir.
     *
     * @param  list<string>  $files
     */
    private function archiveWithSystemTar(string $source, array $files, string $manifest, string $base): bool
    {
        $workDirectory = sys_get_temp_dir().'/package-'.bin2hex(random_bytes(6));
        $tar = $base.'.tar';

        if (! mkdir($workDirectory, 0o700, true) && ! is_dir($workDirectory)) {
            return false;
        }

        try {
            file_put_contents($workDirectory.'/files.txt', implode("\n", $files)."\n");
            file_put_contents($workDirectory.'/'.self::MANIFEST, $manifest);

            // COPYFILE_DISABLE: macOS tar'ının `._*` üst veri dosyaları eklemesini engeller.
            $env = ['COPYFILE_DISABLE' => '1'];
            $create = Process::env($env)->timeout(1800)->run(['tar', '-cf', $tar, '-C', $source, '-T', $workDirectory.'/files.txt']);
            $append = $create->successful() ? Process::env($env)->timeout(60)->run(['tar', '-rf', $tar, '-C', $workDirectory, self::MANIFEST]) : $create;
            $compress = $append->successful() ? Process::timeout(1800)->run(['gzip', '-nf', $tar]) : $append;

            if (! $compress->successful()) {
                @unlink($tar);
                @unlink($base.'.tar.gz');

                return false;
            }

            return true;
        } finally {
            @unlink($workDirectory.'/files.txt');
            @unlink($workDirectory.'/'.self::MANIFEST);
            @rmdir($workDirectory);
        }
    }

    /**
     * Yedek yol: PHP ile arşivler (yavaş; yalnız sistem `tar`ı yoksa).
     *
     * @param  list<string>  $files
     */
    private function archiveWithPhar(string $source, array $files, string $manifest, string $base): void
    {
        $tar = $base.'.tar';
        $phar = new PharData($tar);

        foreach ($files as $file) {
            $phar->addFile($source.'/'.$file, $file);
        }

        $phar->addFromString(self::MANIFEST, $manifest);
        $phar->compress(Phar::GZ);
        unset($phar);
        @unlink($tar);
    }

    /** @return list<string> Arşivdeki dosya yolları. */
    public function listArchive(string $archive): array
    {
        $listing = Process::timeout(600)->run(['tar', '-tzf', $archive]);

        if ($listing->successful()) {
            $paths = array_values(array_filter(array_map(fn (string $line): string => (string) preg_replace('#^\./#', '', $line), explode("\n", $listing->output())), fn (string $line): bool => $line !== '' && ! str_ends_with($line, '/')));
            sort($paths);

            return $paths;
        }

        $root = 'phar://'.$archive.'/';
        $paths = [];

        foreach (new RecursiveIteratorIterator(new PharData($archive)) as $file) {
            $paths[] = substr((string) $file->getPathname(), strlen($root));
        }

        sort($paths);

        return $paths;
    }

    private function manifest(string $source, string $version, ?string $gitSha, int $fileCount): string
    {
        $lock = $source.'/composer.lock';

        return (string) json_encode([
            'version' => $version,
            'git_sha' => $gitSha,
            'built_at' => now()->toIso8601String(),
            'php_version' => PHP_VERSION,
            'composer_lock_sha256' => is_file($lock) ? hash_file('sha256', $lock) : null,
            'file_count' => $fileCount,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
