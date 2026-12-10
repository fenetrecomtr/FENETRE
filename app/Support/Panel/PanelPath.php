<?php

namespace App\Support\Panel;

use Filament\Facades\Filament;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Yönetim paneli adresinin TEK kaynağı. Adres panelden değiştirilebilir (`PanelSettings`, varsayılan `admin`);
 * kodun hiçbir yeri `/admin` yazmaz, buradan sorar.
 *
 * Okuma:
 *  - `current()`, `relative()`, `url()`, `loginUrl()`, `matches()`: bu sürecin rotalarını kaydettiği adres.
 *  - `resolve()`: bir sonraki açılışın kullanacağı adres (yalnız panel sağlayıcısı ve yönetim araçları).
 *
 * Açılışta veritabanına gidilmez: ayarın bir aynası depolama altında tutulur (veritabanı başına ayrı dosya).
 * Ayna yoksa ayar bir kez veritabanından okunup ayna yazılır; veritabanı erişilemezse varsayılan adres geçerlidir.
 * Ayna config önbelleğine girmez. Rota önbelleği adrese göre ayrı dosyadır (`pinRouteCache`): adres değişince
 * eski adresin önbelleği kullanılmaz, yeni adresinki `route:cache` ile üretilene dek rotalar dosyalardan yüklenir.
 */
final class PanelPath
{
    public const DEFAULT = 'admin';

    /** Filament panel kimliği; adresten bağımsızdır ve değişmez. */
    public const PANEL_ID = 'admin';

    public const MIN_LENGTH = 3;

    public const MAX_LENGTH = 40;

    /** Küçük harfle başlayan, harf/rakam ve tekil tirelerden oluşan tek yol parçası. */
    public const PATTERN = '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D';

    private const CONTAINER_KEY = 'panel.path';

    private const ROUTE_CACHE_VARIABLE = 'APP_ROUTES_CACHE';

    private const ROUTE_CACHE_SUFFIX = '/\.panel-[a-z0-9-]+(?=\.php$)/';

    /** Panel sağlayıcısının kayıt adımı: adresi çözer ve rota önbelleği dosyasını ona göre seçer. */
    public static function boot(Application $app): void
    {
        $path = self::resolve();

        $app->instance(self::CONTAINER_KEY, $path);

        self::pinRouteCache($path);
        $app->forgetInstance('routes.cached');
    }

    /** `boot()` ile bu uygulama için çözülmüş adres (panel kaydında kullanılır). */
    public static function booted(): string
    {
        return app()->bound(self::CONTAINER_KEY) ? (string) app(self::CONTAINER_KEY) : self::resolve();
    }

    /** Bu süreçte panelin kayıtlı olduğu adres; eğik çizgisiz (örn. `admin`). */
    public static function current(): string
    {
        return trim(Filament::getPanel(self::PANEL_ID)->getPath(), '/');
    }

    /** Kök göreli adres (örn. `/admin`). */
    public static function relative(): string
    {
        return '/'.self::current();
    }

    /** Panel altındaki bir sayfanın mutlak adresi; `$path` verilirse başka (örn. yeni kaydedilen) panel adresi için. */
    public static function url(string $suffix = '', ?string $path = null): string
    {
        return url(rtrim(($path ?? self::current()).'/'.ltrim($suffix, '/'), '/'));
    }

    /** Giriş ekranının mutlak adresi (genel sayfalardan panele yönlendirme için). */
    public static function loginUrl(): string
    {
        return (string) Filament::getPanel(self::PANEL_ID)->getLoginUrl();
    }

    public static function isDefault(): bool
    {
        return self::current() === self::DEFAULT;
    }

    /** İstek panelin altında mı? */
    public static function matches(Request $request): bool
    {
        $path = self::current();

        return $request->is($path, $path.'/*');
    }

    /**
     * Site içeriğine verilemeyen ilk yol parçaları: `sharedSegments()` ve yürürlükteki panel adresi.
     * Yalnız sunucu içi kararlar içindir; herkese açık çıktıya (betik, robots) yazılmaz, özel adresi açığa vurur.
     *
     * @return list<string>
     */
    public static function reservedSegments(): array
    {
        return array_values(array_unique([...self::sharedSegments(), self::current()]));
    }

    /**
     * Panel adresi hariç ayrılmış ilk yol parçaları (herkese açık çıktıya yazılabilir): yapılandırma listesi, ortamla
     * değişebilen lisans API öneki ve her dildeki hesap ekranı slug'ları (`config/accounts.php` tek kaynaktır; listeye
     * elle kopyalanmaz).
     *
     * @return list<string>
     */
    public static function sharedSegments(): array
    {
        $accounts = [];

        foreach ((array) config('accounts.slugs') as $perLocale) {
            array_push($accounts, ...array_values((array) $perLocale));
        }

        return array_values(array_unique(array_map('strval', [
            ...(array) config('site.reserved_segments'),
            explode('/', trim((string) config('licensing.route_prefix'), '/'))[0],
            ...$accounts,
        ])));
    }

    /**
     * Hiçbir zaman panel adresi olamayacak parçalar (teknik uçlar, genel site uçları, dil kodları). Veritabanına ve
     * rota tablosuna bakmaz; açılışta da güvenle kullanılır.
     *
     * @return list<string>
     */
    public static function forbiddenSegments(): array
    {
        $segments = [
            ...self::sharedSegments(),
            ...(array) config('panel.path.forbidden'),
            ...array_values((array) config('site.segments')),
            ...array_keys((array) config('locales.supported')),
        ];

        return array_values(array_diff(array_unique(array_map('strval', $segments)), [self::DEFAULT, '']));
    }

    /** Biçim ve sabit yasaklar açısından kullanılabilir mi? (İçerik çakışmaları `PanelPathValidator` işidir.) */
    public static function isUsable(string $path): bool
    {
        return preg_match(self::PATTERN, $path) === 1
            && strlen($path) >= self::MIN_LENGTH
            && strlen($path) <= self::MAX_LENGTH
            && ! str_starts_with($path, 'livewire')
            && ! in_array($path, self::forbiddenSegments(), true);
    }

    /** Bir sonraki açılışın adresi: ayna, yoksa veritabanındaki ayar, o da okunamazsa varsayılan. */
    public static function resolve(): string
    {
        $mirrored = self::readMirror();

        if ($mirrored !== null) {
            return $mirrored;
        }

        $stored = self::stored();

        if ($stored === null) {
            return self::DEFAULT;
        }

        // Var olan dosya ezilmez: aynı anda adresi değiştiren sürecin yazdığı ayna önceliklidir.
        self::createMirror($stored);

        return $stored;
    }

    /** Veritabanındaki kullanılabilir ayar; ayar yoksa, geçersizse ya da veritabanı erişilemezse null. */
    public static function stored(): ?string
    {
        try {
            $payload = DB::table('settings')->where('group', 'panel')->where('name', 'path')->value('payload');
        } catch (Throwable) {
            return null;
        }

        $path = is_string($payload) ? json_decode($payload, true) : null;

        return is_string($path) && self::isUsable($path) ? $path : null;
    }

    /** Ayna dosyasının yolu; aynı depolamayı paylaşan farklı veritabanları (test, e2e) birbirini etkilemez. */
    public static function mirrorFile(): string
    {
        $connection = (array) config('database.connections.'.config('database.default'));
        $identity = implode('|', array_map(
            fn (string $key): string => is_scalar($connection[$key] ?? null) ? (string) $connection[$key] : '',
            ['driver', 'url', 'host', 'port', 'database'],
        ));

        return storage_path('app/panel-path-'.substr(sha1($identity), 0, 12));
    }

    public static function readMirror(): ?string
    {
        $file = self::mirrorFile();
        $contents = is_file($file) ? @file_get_contents($file) : false;

        if ($contents === false) {
            return null;
        }

        $path = rtrim($contents, "\n");

        return self::isUsable($path) ? $path : null;
    }

    /** Aynayı atomik olarak yazar (geçici dosya + yeniden adlandırma). */
    public static function writeMirror(string $path): bool
    {
        $file = self::mirrorFile();
        $temporary = $file.'.'.bin2hex(random_bytes(6));

        if (@file_put_contents($temporary, $path."\n") === false) {
            return false;
        }

        @chmod($temporary, 0664);

        if (! @rename($temporary, $file)) {
            @unlink($temporary);

            return false;
        }

        return true;
    }

    public static function forgetMirror(): void
    {
        if (is_file(self::mirrorFile())) {
            @unlink(self::mirrorFile());
        }
    }

    /** Aynayı veritabanından tazeler (şema değişimi ya da geri yükleme sonrası); ayar okunamazsa ayna silinir. */
    public static function refreshMirror(): void
    {
        $stored = self::stored();

        $stored === null ? self::forgetMirror() : self::writeMirror($stored);
    }

    /** Verilen adres için rota önbelleği dosyası (varsayılan adreste çerçevenin kendi dosyası). */
    public static function routeCacheFile(string $path): string
    {
        $current = app()->getCachedRoutesPath();
        $base = (string) preg_replace(self::ROUTE_CACHE_SUFFIX, '', $current);

        return $path === self::DEFAULT ? $base : (string) preg_replace('/\.php$/', '.panel-'.$path.'.php', $base);
    }

    /**
     * Çerçevenin rota önbelleği yolunu adrese bağlar. `putenv` bilerek kullanılmaz: alt süreçler kendi adresini
     * kendisi çözer; devralınan ek de her açılışta ayıklanır.
     */
    private static function pinRouteCache(string $path): void
    {
        $configured = $_SERVER[self::ROUTE_CACHE_VARIABLE] ?? $_ENV[self::ROUTE_CACHE_VARIABLE] ?? null;
        $original = is_string($configured) ? (string) preg_replace(self::ROUTE_CACHE_SUFFIX, '', $configured) : null;

        if ($path !== self::DEFAULT) {
            $base = $original ?? 'bootstrap/cache/routes-v7.php';
            $original = (string) preg_replace('/\.php$/', '.panel-'.$path.'.php', $base);
        } elseif ($original === 'bootstrap/cache/routes-v7.php') {
            $original = null;
        }

        if ($original === null) {
            unset($_SERVER[self::ROUTE_CACHE_VARIABLE], $_ENV[self::ROUTE_CACHE_VARIABLE]);

            return;
        }

        $_SERVER[self::ROUTE_CACHE_VARIABLE] = $_ENV[self::ROUTE_CACHE_VARIABLE] = $original;
    }

    private static function createMirror(string $path): void
    {
        $handle = @fopen(self::mirrorFile(), 'x');

        if ($handle === false) {
            return;
        }

        fwrite($handle, $path."\n");
        fclose($handle);
        @chmod(self::mirrorFile(), 0664);
    }
}
