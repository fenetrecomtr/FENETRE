<?php

namespace Tests\Support;

use Illuminate\Support\Facades\File;

/** Dağıtım testleri için geçici dizin düzenleri (sürüm kökü, paket kaynağı, sahte PHP). */
final class OpsDeployFixtures
{
    /** Geçici çalışma dizini; test bitince `cleanup` ile silinir. */
    public static function directory(): string
    {
        $path = sys_get_temp_dir().'/ops-deploy-'.bin2hex(random_bytes(4));
        mkdir($path, 0o755, true);

        return (string) realpath($path);
    }

    public static function cleanup(string $path): void
    {
        File::deleteDirectory($path);
    }

    /**
     * `releases/` altında verilen sürümleri oluşturur; sonuncusu canlı olur.
     *
     * @param  list<string>  $releases  Eskiden yeniye
     */
    public static function releaseRoot(array $releases): string
    {
        $root = self::directory();

        foreach ($releases as $release) {
            mkdir($root.'/releases/'.$release, 0o755, true);
        }

        mkdir($root.'/shared', 0o755, true);
        symlink('releases/'.end($releases), $root.'/current');

        return $root;
    }

    /**
     * Hem paketlenecek hem de dışlanması gereken dosyalardan oluşan örnek proje kaynağı.
     *
     * @return array{allowed: list<string>, forbidden: list<string>}
     */
    public static function projectSource(string $source): array
    {
        $allowed = [
            'artisan', 'composer.json', 'composer.lock', '.env.example', 'app/Models/Thing.php', 'config/app.php',
            'database/migrations/2026_01_01_000000_create_things_table.php', 'lang/tr/app.php', 'public/index.php',
            'public/build/manifest.json', 'resources/views/welcome.blade.php', 'vendor/autoload.php',
            'vendor/acme/pkg/src/Pkg.php', 'vendor/acme/pkg/LICENSE',
        ];

        $forbidden = [
            'AGENTS.md', 'CLAUDE.md', 'README.md', 'docs/spec.md', 'backup/chat.md', '.claude/settings.json', '.cursor/rules',
            '.windsurf/x', '.idea/workspace.xml', '.vscode/settings.json', '.DS_Store', 'app/.DS_Store', '.env', '.env.production',
            'auth.json', 'boost.json', '.mcp.json', 'tests/Feature/ExampleTest.php', 'deploy/scripts/deploy.sh', 'phpunit.xml',
            'phpstan.neon', 'package.json', 'package-lock.json', 'vite.config.js', 'node_modules/x/index.js', '.git/HEAD',
            'storage/logs/app.log', 'bootstrap/cache/config.php', 'dist/old.tar.gz', 'dump.sql', 'keys/signing.pem',
            'e2e/specs/login.spec.js', 'e2e/.run/run.json', 'app/debug.log', 'vendor/acme/pkg/README.md', 'vendor/acme/pkg/CHANGELOG.md', 'vendor/acme/pkg/docs/guide.html',
        ];

        foreach ([...$allowed, ...$forbidden] as $file) {
            $directory = dirname($source.'/'.$file);
            is_dir($directory) || mkdir($directory, 0o755, true);
            file_put_contents($source.'/'.$file, 'x');
        }

        return ['allowed' => $allowed, 'forbidden' => $forbidden];
    }

    /** Çağrılarını günlüğe yazan sahte `php`; `FAKE_PHP_FAIL` komut parçasıyla eşleşen çağrıda hata verir. */
    public static function fakePhp(string $directory): string
    {
        $path = $directory.'/fake-php';
        file_put_contents($path, <<<'SH'
#!/bin/sh
echo "$PWD :: $*" >> "$FAKE_PHP_LOG"
case "$*" in
  *"list --raw"*) printf 'ops:backup  Yedek\n' ;;
  *"--signed-url"*) printf 'https://fake.invalid/health/detailed?signature=x\n' ;;
esac
if [ -n "${FAKE_PHP_FAIL:-}" ]; then
  case "$*" in *"$FAKE_PHP_FAIL"*) exit 1 ;; esac
fi
exit 0
SH);
        chmod($path, 0o755);

        return $path;
    }

    /**
     * Sahte `curl`: argümanlarını `FAKE_CURL_LOG` dosyasına yazar; durum kodu `FAKE_CURL_CODE` (varsayılan 200), imzalı sağlık yanıtı gövdesi `FAKE_CURL_BODY`.
     * Dönen dizin `PATH` başına eklenir; ağa hiç çıkılmaz.
     */
    public static function fakeCurl(string $directory): string
    {
        $bin = $directory.'/bin';
        mkdir($bin, 0o755, true);
        file_put_contents($bin.'/curl', <<<'SH'
#!/bin/sh
[ -n "${FAKE_CURL_LOG:-}" ] && echo "$*" >> "$FAKE_CURL_LOG"
case "$*" in
  *"%{http_code}"*) printf '%s' "${FAKE_CURL_CODE:-200}" ;;
  *" -I "*|*"-sSI"*|*"-sI"*) printf 'HTTP/2 200\r\ncontent-type: text/html\r\n' ;;
  *) printf '%s' "${FAKE_CURL_BODY:-{\"status\":\"ok\"}}" ;;
esac
exit 0
SH);
        chmod($bin.'/curl', 0o755);

        return $bin;
    }
}
