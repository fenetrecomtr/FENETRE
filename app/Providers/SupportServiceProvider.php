<?php

namespace App\Providers;

use App\Http\Middleware\Support\ResolvePortalLocale;
use App\Models\Support\AssignmentRule;
use App\Models\Support\BlockedSender;
use App\Models\Support\CannedResponse;
use App\Models\Support\CsatResponse;
use App\Models\Support\SupportCategory;
use App\Models\Support\SupportHoliday;
use App\Models\Support\SupportMailbox;
use App\Models\Support\SupportQueue;
use App\Models\Support\SupportSlaPolicy;
use App\Models\Support\SupportTag;
use App\Models\Support\Ticket;
use App\Policies\SupportAssignmentRulePolicy;
use App\Policies\SupportBlockedSenderPolicy;
use App\Policies\SupportCannedResponsePolicy;
use App\Policies\SupportCategoryPolicy;
use App\Policies\SupportCsatResponsePolicy;
use App\Policies\SupportHolidayPolicy;
use App\Policies\SupportMailboxPolicy;
use App\Policies\SupportQueuePolicy;
use App\Policies\SupportSlaPolicyPolicy;
use App\Policies\SupportTagPolicy;
use App\Policies\SupportTicketPolicy;
use App\Services\Support\Notifications\CommsSupportNotifier;
use App\Services\Support\Notifications\SupportNotifier;
use App\Services\Support\Portal\ArticleSuggester;
use App\Services\Support\Portal\PortalConfig;
use App\Services\Support\Portal\PostArticleSuggester;
use App\Services\Support\Reports\SupportReportService;
use App\Services\Support\Sla\BusinessHoursProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Destek: oran sınırlayıcıları, olay dinleyicileri, bildirim bağları ve servis bağları.
 *
 * Bu sınıf ortak bir kayıt noktasıdır: ilgili alanın görevi servis bağlarını `register()`, oran sınırlayıcı ve
 * dinleyicilerini `boot()` içine ekler. Böylece `AppServiceProvider` ve `bootstrap/app.php` ortak dosya olarak kalır.
 */
class SupportServiceProvider extends ServiceProvider
{
    /**
     * Model => politika. `App\Policies\Support\*` adlandırması Laravel'in otomatik keşfine uymadığı için
     * politikalar açıkça kaydedilir (tanımsız yetenek varsayılan olarak reddedilir).
     *
     * @var array<class-string, class-string>
     */
    private const POLICIES = [
        Ticket::class => SupportTicketPolicy::class,
        SupportQueue::class => SupportQueuePolicy::class,
        SupportCategory::class => SupportCategoryPolicy::class,
        SupportTag::class => SupportTagPolicy::class,
        SupportSlaPolicy::class => SupportSlaPolicyPolicy::class,
        SupportHoliday::class => SupportHolidayPolicy::class,
        AssignmentRule::class => SupportAssignmentRulePolicy::class,
        BlockedSender::class => SupportBlockedSenderPolicy::class,
        CannedResponse::class => SupportCannedResponsePolicy::class,
        SupportMailbox::class => SupportMailboxPolicy::class,
        CsatResponse::class => SupportCsatResponsePolicy::class,
    ];

    /** Servis bağlarını kaydeder. */
    public function register(): void
    {
        // Bildirim çıkışı: olaylar iletişim altyapısının dağıtıcısına (kanal, tercih, şablon) iletilir.
        $this->app->bind(SupportNotifier::class, CommsSupportNotifier::class);

        // Portal: bilgi bankası önerisi yayımlanmış içerikten gelir.
        $this->app->singleton(PortalConfig::class);
        $this->app->bind(ArticleSuggester::class, PostArticleSuggester::class);

        // Çalışma takvimi istek başına bir kez kurulur.
        $this->app->scoped(BusinessHoursProvider::class);
        // Aynı istekteki rapor widget'ları günlük seriyi paylaşır (her widget'ın yeni örnek alıp seriyi yeniden kurması önlenir).
        $this->app->scoped(SupportReportService::class);
    }

    /** Dinleyici, oran sınırlayıcı ve ara katman kayıtlarını başlatır. */
    public function boot(): void
    {
        foreach (self::POLICIES as $model => $policy) {
            Gate::policy($model, $policy);
        }

        $this->registerPortalLimiters();

        // Livewire güncelleme istekleri portal rotasının dil ara katmanını da çalıştırır (dil, istekler arasında korunur).
        Livewire::addPersistentMiddleware([ResolvePortalLocale::class]);
    }

    /** Genel portal oran sınırları (istek/dakika; değerler `config/support.php`). */
    private function registerPortalLimiters(): void
    {
        RateLimiter::for('support-portal', fn (Request $request): Limit => Limit::perMinute((int) config('support.rate_limits.portal_per_minute'))->by($request->ip()));
        RateLimiter::for('support-inbound', fn (Request $request): Limit => Limit::perMinute((int) config('support.rate_limits.inbound_webhook_per_minute'))->by(self::routeKey($request->route('mailbox')).'|'.$request->ip()));
        RateLimiter::for('support-csat', fn (Request $request): Limit => Limit::perMinute((int) config('support.portal.limits.csat_per_ip_minute'))->by($request->ip()));
    }

    /** Sınırlayıcı anahtarı: rota bağı çözülmüşse model kimliği, değilse ham rota değeri. */
    private static function routeKey(mixed $value): string
    {
        return $value instanceof Model ? (string) $value->getKey() : (string) $value;
    }
}
