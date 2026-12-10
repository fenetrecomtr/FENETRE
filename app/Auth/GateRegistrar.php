<?php

namespace App\Auth;

use App\Models\Api\PersonalAccessToken;
use App\Models\Api\WebhookDelivery;
use App\Models\Api\WebhookEndpoint;
use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Policies\ApiTokenPolicy;
use App\Policies\GuardsRecordState;
use App\Policies\WebhookDeliveryPolicy;
use App\Policies\WebhookEndpointPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Spatie\Activitylog\Models\Activity;

/**
 * Gate kaydı: Sahip geçişi ve her izin için yetenek tanımı. Politikalar `App\Policies` altında
 * otomatik keşfedilir; bu sınıf yalnızca izin adlarını bilir.
 */
final class GateRegistrar
{
    /** Etkinlik günlüğü kayıtlarında hiç kimseye açılmayan yetenekler. */
    private const ACTIVITY_WRITE_ABILITIES = ['create', 'update', 'delete', 'deleteAny', 'restore', 'restoreAny', 'forceDelete', 'forceDeleteAny'];

    /**
     * Kayıt durumuna bağlı yetenekler: "plana bağlı modül silinemez", "kalıcı silme yalnız silinmiş kayıtta",
     * "sabit dosya silinemez", "yalnız yayımlanmış fatura geçersiz kılınır" gibi değişmezler politikada yaşar. Model verildiğinde bunlar Sahip için de
     * politikaya bırakılır (Sahip'in izni haritada zaten vardır, politika yalnızca durumu denetler).
     */
    private const RECORD_STATE_ABILITIES = ['delete', 'restore', 'forceDelete', 'cancel', 'void', 'issueCreditNote', 'linkLegalDocument'];

    /**
     * Kayıt durumunu denetleyen politikalarda (`GuardsRecordState`) Sahip'e de politika uygulanan yetenekler. Her kaynakta
     * değil yalnız işaretli politikalarda: durum kuralı olmayan kayıtların düzenlemesi Sahip için serbest kalır.
     */
    private const GUARDED_WRITE_ABILITIES = ['update', 'adjust'];

    public static function register(): void
    {
        // Yalnızca etkin Sahip tüm yeteneklerden geçer. `false` ASLA dönmez: diğer roller (ve pasif Sahip)
        // için karar `null` ile politikaya/yetenek tanımına bırakılır, böylece hiçbir rol reddedilmeden bypass edilmez.
        // İstisna: kayıt durumu değişmezleri (silme/geri yükleme/kalıcı silme, iptal, fatura geçersiz kılma/kredi notu/resmî belge) Sahip için de politikada değerlendirilir.
        // İstisna: kayıt durumu denetleyen politikalarda (`GuardsRecordState`) `update`/`adjust` da Sahip için politikada değerlendirilir.
        // İstisna: etkinlik günlüğü salt-eklemedir; yazma yetenekleri Sahip için de politikaya (hep red) bırakılır.
        Gate::before(function (User $user, string $ability, array $arguments): ?bool {
            if (in_array($ability, self::ACTIVITY_WRITE_ABILITIES, true) && self::concernsActivity($arguments[0] ?? null)) {
                return null;
            }

            if (in_array($ability, self::RECORD_STATE_ABILITIES, true) && ($arguments[0] ?? null) instanceof Model) {
                return null;
            }

            if (in_array($ability, self::GUARDED_WRITE_ABILITIES, true) && self::hasStateGuardedPolicy($arguments[0] ?? null)) {
                return null;
            }

            return $user->isOwner() && $user->is_active ? true : null;
        });

        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(PersonalAccessToken::class, ApiTokenPolicy::class);
        Gate::policy(WebhookEndpoint::class, WebhookEndpointPolicy::class);
        Gate::policy(WebhookDelivery::class, WebhookDeliveryPolicy::class);

        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->hasPermission($permission));
        }
    }

    /** Yetenek bağımsız değişkeni, kayıt durumunu denetleyen bir politikaya sahip model mi? */
    private static function hasStateGuardedPolicy(mixed $argument): bool
    {
        return $argument instanceof Model && Gate::getPolicyFor($argument) instanceof GuardsRecordState;
    }

    /** Yetenek bağımsız değişkeni bir etkinlik kaydı mı (nesne veya sınıf adı)? */
    private static function concernsActivity(mixed $argument): bool
    {
        return $argument instanceof Activity || $argument === Activity::class;
    }
}
