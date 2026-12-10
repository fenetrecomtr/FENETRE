<?php

namespace App\Support\Dashboard\Cache;

use App\Models\Billing\Payment;
use App\Models\Billing\Refund;
use App\Models\Billing\Subscription;
use App\Models\Billing\SubscriptionItem;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Installation;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseModule;
use App\Models\LicenseModuleRequest;
use App\Models\LicenseRelease;
use App\Models\LicenseSigningKey;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\Monitoring\StateChange;
use App\Models\SeoTextFile;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Support\Dashboard\DashboardDomain;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Spatie\Activitylog\Models\Activity;

/**
 * Hangi model değişimi hangi alanın önbellek çağını artırır. Kayıtlar tek yerde durur (modeller dağınık kirlenmez);
 * yeni model eklemek bu tabloya bir satır eklemektir. Dinleyiciler eşzamanlıdır: çağ artırmak ucuzdur.
 */
final class DashboardInvalidation
{
    /** Model olayları: oluşturma, güncelleme, silme, geri yükleme. */
    private const EVENTS = ['created', 'updated', 'deleted', 'restored'];

    /**
     * Model -> etkilenen alanlar. Çok sık güncellenen "izleme" sütunları (son kontrol, son görülme, son etkinlik vb.)
     * çağı artırmaz; bunlar için `ignore` (yalnız bu sütunlar değiştiyse yoksay) ya da `only` (yalnız bu sütunlar
     * değiştiyse artır) kullanılır.
     *
     * @return array<class-string, array{domains: list<DashboardDomain>, ignore?: list<string>, only?: list<string>}>
     */
    public static function map(): array
    {
        return [
            Customer::class => ['domains' => [DashboardDomain::Customers]],
            Page::class => ['domains' => [DashboardDomain::Content]],
            PageTranslation::class => ['domains' => [DashboardDomain::Content]],
            CustomerContact::class => ['domains' => [DashboardDomain::Customers]],
            Installation::class => ['domains' => [DashboardDomain::Customers]],
            License::class => ['domains' => [DashboardDomain::Licenses, DashboardDomain::Renewals], 'ignore' => ['last_check_at', 'last_check_verdict', 'reported_version', 'updated_at']],
            LicenseModule::class => ['domains' => [DashboardDomain::Licenses]],
            LicenseActivation::class => ['domains' => [DashboardDomain::Licenses], 'ignore' => ['last_seen_at', 'last_ip', 'reported_version', 'last_activated_at', 'activation_count', 'updated_at']],
            LicenseModuleRequest::class => ['domains' => [DashboardDomain::ModuleRequests]],
            Payment::class => ['domains' => [DashboardDomain::Payments], 'ignore' => ['last_synced_at', 'updated_at']],
            Refund::class => ['domains' => [DashboardDomain::Payments]],
            Subscription::class => ['domains' => [DashboardDomain::Licenses, DashboardDomain::Renewals]],
            SubscriptionItem::class => ['domains' => [DashboardDomain::Licenses, DashboardDomain::Renewals]],
            Ticket::class => ['domains' => [DashboardDomain::Support], 'ignore' => ['last_activity_at', 'last_customer_message_at', 'last_agent_message_at', 'message_count', 'updated_at']],
            StateChange::class => ['domains' => [DashboardDomain::Monitoring]],
            MonitoringIncident::class => ['domains' => [DashboardDomain::Monitoring]],
            SeoTextFile::class => ['domains' => [DashboardDomain::Security]],
            LicenseSigningKey::class => ['domains' => [DashboardDomain::Security]],
            LicenseRelease::class => ['domains' => [DashboardDomain::Security]],
            User::class => ['domains' => [DashboardDomain::Security], 'only' => ['role', 'is_active', 'app_authentication_secret', 'locked_until']],
        ];
    }

    /** Dinleyicileri kaydeder. */
    public static function register(): void
    {
        foreach (self::map() as $model => $rule) {
            foreach (self::EVENTS as $event) {
                Event::listen("eloquent.{$event}: {$model}", function (Model $record) use ($event, $rule): void {
                    if ($event === 'updated' && ! self::isRelevant($record, $rule)) {
                        return;
                    }

                    foreach ($rule['domains'] as $domain) {
                        DashboardEpoch::bump($domain);
                    }
                });
            }
        }

        // Etkinlik kaydı sık yazılır: çağ her kayıtta artar (ucuz), canlı sinyali ise `DashboardEpoch` pencere ve
        // izleyen yayınla birleştirir; böylece pencere içindeki son etkinlik asla yutulmaz.
        Event::listen('eloquent.created: '.Activity::class, function (): void {
            DashboardEpoch::bump(DashboardDomain::Activity);
        });
    }

    /**
     * Güncelleme çağı artırmaya değer mi? Yalnız izleme sütunları değiştiyse değildir.
     *
     * @param  array{domains: list<DashboardDomain>, ignore?: list<string>, only?: list<string>}  $rule
     */
    private static function isRelevant(Model $record, array $rule): bool
    {
        $changed = array_keys($record->getChanges());

        if (isset($rule['only'])) {
            return array_intersect($changed, $rule['only']) !== [];
        }

        return isset($rule['ignore']) ? array_diff($changed, $rule['ignore']) !== [] : true;
    }
}
