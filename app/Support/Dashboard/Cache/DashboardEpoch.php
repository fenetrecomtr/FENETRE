<?php

namespace App\Support\Dashboard\Cache;

use App\Events\Dashboard\DashboardDomainChanged;
use App\Jobs\Dashboard\FlushDashboardSignal;
use App\Support\Dashboard\DashboardDomain;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Alan başına önbellek "çağı". `database` önbellek sürücüsünde etiket (tag) yoktur; bu yüzden toplu geçersiz kılma
 * ölçüm anahtarına çağ numarasını katarak yapılır: çağ artınca eski anahtarlar kendiliğinden erişilmez olur.
 *
 * Her artış ayrıca `DashboardDomainChanged` olayını yayınlar (yalnız `{domain, epoch, kind}`; veri taşımaz).
 *
 *  - Yayın, açık bir veritabanı işlemi varsa işlem BAŞARIYLA tamamlandıktan sonra çıkar (`DB::afterCommit`); böylece
 *    istemci henüz kesinleşmemiş eski veriyi okuyup yeni çağ altında önbelleğe yazmaz, geri alınan işlem sinyal çıkarmaz.
 *  - Sinyal fırtınasını önlemek için aynı alanın yayınları pencere (1 sn) içinde birleştirilir; pencerede düşen sinyal
 *    "bekleyen" olarak işaretlenir ve pencere bitince `FlushDashboardSignal` tek bir izleyen (trailing) sinyal yayınlar.
 *    Son değişiklik bu yüzden asla yutulmaz.
 *  - Toplu işlerde `pause()`/`resume()` kullanılır (bkz. `DashboardEpoch::withoutSignals()`).
 */
final class DashboardEpoch
{
    /** Aynı alan için iki yayın arasındaki en kısa süre (saniye). */
    public const SIGNAL_WINDOW_SECONDS = 1;

    /** @var array<string, bool> Duraklatılmış alanlar; değer, duraklatma sırasında artış olup olmadığıdır. */
    private static array $paused = [];

    private static bool $allPaused = false;

    /** Alanın geçerli çağı (hiç artmadıysa 1). */
    public static function current(DashboardDomain $domain): int
    {
        return (int) Cache::get(self::key($domain), 1);
    }

    /** Çağı bir artırır ve (açıksa) alanın kanalında "değişti" sinyali yayınlar. */
    public static function bump(DashboardDomain $domain, string $kind = 'changed'): int
    {
        $epoch = self::advance($domain);

        if (self::$allPaused || isset(self::$paused[$domain->value])) {
            self::$paused[$domain->value] = true;

            return $epoch;
        }

        self::signal($domain, $epoch, $kind);

        return $epoch;
    }

    /** Toplu işlem başlarken sinyalleri bekletir (örn. müşteri içe aktarma); çağ yine de artar. */
    public static function pause(): void
    {
        self::$allPaused = true;
    }

    /** Beklettiği alanlar için tek sinyal yayınlar ve normal çalışmaya döner. */
    public static function resume(): void
    {
        self::$allPaused = false;
        $pending = array_keys(array_filter(self::$paused));
        self::$paused = [];

        foreach ($pending as $value) {
            $domain = DashboardDomain::from($value);
            self::signal($domain, self::current($domain), 'changed');
        }
    }

    /**
     * Toplu işlemi (içe aktarma, tohumlama) sinyal beklemeli çalıştırır: çağ yine artar, ama bitişte alan başına tek sinyal çıkar.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function withoutSignals(callable $callback): mixed
    {
        self::pause();

        try {
            return $callback();
        } finally {
            self::resume();
        }
    }

    /** Testler arası durum sıfırlama. */
    public static function reset(): void
    {
        self::$paused = [];
        self::$allPaused = false;
    }

    private static function advance(DashboardDomain $domain): int
    {
        $key = self::key($domain);

        // Anahtar yoksa ilk çağ 1 sayıldığından ilk değişimde 2'ye geçilir (sürücüler eksik anahtarı farklı artırır).
        if (Cache::add($key, 2)) {
            return 2;
        }

        return (int) Cache::increment($key);
    }

    /** İşlem sonrası sinyal yayını planlar; işlem yoksa hemen çalışır, işlem geri alınırsa hiç çalışmaz. */
    private static function signal(DashboardDomain $domain, int $epoch, string $kind): void
    {
        if (! config('panel.realtime.enabled')) {
            return;
        }

        DB::afterCommit(function () use ($domain, $epoch, $kind): void {
            self::emitOrDefer($domain, $epoch, $kind);
        });
    }

    /** Pencere açıksa hemen yayınlar; değilse bekleyen işareti bırakıp izleyen yayını zamanlar. */
    private static function emitOrDefer(DashboardDomain $domain, int $epoch, string $kind): void
    {
        if (Cache::add(self::windowKey($domain), 1, self::SIGNAL_WINDOW_SECONDS)) {
            // Bu yayın, penceredeyken düşen bekleyen sinyali de kapsar.
            Cache::forget(self::pendingKey($domain));
            self::broadcast($domain, $epoch, $kind);

            return;
        }

        // Yeni çağ numarası her zaman daha büyüktür; izleyen yayın en güncel değeri okur.
        $firstPending = Cache::add(self::pendingKey($domain), $kind, self::SIGNAL_WINDOW_SECONDS * 5);

        if ($firstPending) {
            try {
                FlushDashboardSignal::dispatch($domain->value, $kind)->delay(now()->addSeconds(self::SIGNAL_WINDOW_SECONDS));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    /**
     * Bekleyen sinyal varsa tek bir izleyen yayın çıkarır (pencere bitiminde `FlushDashboardSignal` çağırır). Pencere
     * hâlâ açıksa (örn. gecikmeyi uygulamayan `sync` kuyruk sürücüsü) bekleyen işaret korunur ve ilk sonraki yayına
     * kalır; böylece pencere içinde ikinci bir yayın çıkmaz.
     */
    public static function flushPending(DashboardDomain $domain): void
    {
        if (Cache::has(self::windowKey($domain))) {
            return;
        }

        $kind = Cache::pull(self::pendingKey($domain));

        if ($kind === null) {
            return;
        }

        Cache::put(self::windowKey($domain), 1, self::SIGNAL_WINDOW_SECONDS);
        self::broadcast($domain, self::current($domain), (string) $kind);
    }

    /** Yayın hatası paneli bozmaz: Reverb ulaşılamazsa istemci yoklamaya düşer (bkz. gerçek zamanlı istemci). */
    private static function broadcast(DashboardDomain $domain, int $epoch, string $kind): void
    {
        try {
            DashboardDomainChanged::dispatch($domain, $epoch, $kind);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private static function windowKey(DashboardDomain $domain): string
    {
        return 'dashboard:signal:'.$domain->value;
    }

    private static function pendingKey(DashboardDomain $domain): string
    {
        return 'dashboard:signal:pending:'.$domain->value;
    }

    private static function key(DashboardDomain $domain): string
    {
        return 'dashboard:epoch:'.$domain->value;
    }
}
