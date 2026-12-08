<?php

namespace App\Providers;

use App\Models\LicenseCheckLog;
use App\Services\Licensing\LicenseKeyGenerator;
use App\Services\Licensing\LicenseOptions;
use App\Services\Licensing\SettingsLicenseOptions;
use App\Services\Licensing\SigningKeyManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Lisans sunucusu: oran sınırlayıcıları (`RateLimiter::for`), ara katman takma adları, olay dinleyicileri ve servis bağları.
 *
 * Bu sınıf ortak bir kayıt noktasıdır: ilgili alanın görevi servis bağlarını `register()`, oran sınırlayıcı ve
 * dinleyicilerini `boot()` içine ekler. Böylece `AppServiceProvider` ve `bootstrap/app.php` ortak dosya olarak kalır.
 */
class LicensingServiceProvider extends ServiceProvider
{
    /** Servis bağlarını kaydeder. */
    public function register(): void
    {
        // İş kuralı ayarlarının kaynağı: panel ayarı (boşsa yapılandırma varsayılanı).
        $this->app->singleton(LicenseOptions::class, SettingsLicenseOptions::class);
        $this->app->singleton(SigningKeyManager::class);
    }

    /** Dinleyici, oran sınırlayıcı ve ara katman kayıtlarını başlatır. */
    public function boot(): void
    {
        $this->registerRateLimiters();
        $this->scheduleCheckLogPruning();
        $this->scheduleHealthCheck();
    }

    /** Saklama süresi (KVKK: IP adresi içerir) dolan istek günlüğü satırları her gece toplu budanır. */
    private function scheduleCheckLogPruning(): void
    {
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule
            ->command('model:prune', ['--model' => [LicenseCheckLog::class]])
            ->dailyAt('03:35')
            ->withoutOverlapping());
    }

    /** Anahtar dizini, APP_URL, vekil ve saat sağlığı saatlik denetlenir; hata düzeyi sorun sıralı çıkış koduyla görünür. */
    private function scheduleHealthCheck(): void
    {
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule
            ->command('licensing:health')
            ->hourly()
            ->withoutOverlapping());
    }

    /**
     * Sınır değerleri `config/licensing.php`'dedir ve istek anında okunur (ortamla değiştirilebilir).
     * Aşımda `LimitLicenseCalls` ayrıntısız, imzasız 429 döndürür.
     */
    private function registerRateLimiters(): void
    {
        RateLimiter::for('license-global', fn (Request $request) => Limit::perMinute($this->limitOf('global_per_minute'))
            ->by('global|'.$request->ip()));

        // Aktivasyon: IP+anahtar başına dakikada, ayrıca IP başına saatte sınır.
        RateLimiter::for('license-activate', fn (Request $request) => [
            Limit::perMinute($this->limitOf('activate_per_minute'))->by('activate|'.$request->ip().'|'.$this->keyHash($request)),
            Limit::perHour($this->limitOf('activate_per_hour_ip'))->by('activate-ip|'.$request->ip()),
        ]);

        RateLimiter::for('license-check', fn (Request $request) => Limit::perHour($this->limitOf('check_per_hour'))
            ->by('check|'.$this->keyHash($request)));

        RateLimiter::for('license-module', fn (Request $request) => Limit::perHour($this->limitOf('module_per_hour'))
            ->by('module|'.$this->keyHash($request)));

        RateLimiter::for('license-update', fn (Request $request) => Limit::perHour($this->limitOf('update_per_hour'))
            ->by('update|'.$this->keyHash($request)));
    }

    private function limitOf(string $name): int
    {
        return max(1, (int) config('licensing.limits.'.$name));
    }

    /**
     * Sayaç anahtarındaki anahtar kimliği (ham anahtar sayaca girmez). Üretilen biçime uymayan değerler (rastgele
     * anahtarlarla sayaç şişirme) anahtar başına değil, IP başına tek kovayı paylaşır; anahtar yoksa ortak kova.
     */
    private function keyHash(Request $request): string
    {
        $key = $request->input('key');

        return match (true) {
            ! is_string($key) || $key === '' => 'none',
            ! app(LicenseKeyGenerator::class)->looksValid($key) => 'malformed|'.$request->ip(),
            default => hash('sha256', $key),
        };
    }
}
