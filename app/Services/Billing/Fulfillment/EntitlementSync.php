<?php

namespace App\Services\Billing\Fulfillment;

use App\Enums\Billing\GrantSource;
use App\Enums\Billing\ItemKind;
use App\Enums\Billing\ItemStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\SubscriptionStatus;
use App\Enums\Licensing\LicenseStatus;
use App\Enums\Licensing\ModuleGrantEffect;
use App\Models\Billing\Order;
use App\Models\Billing\OrderItem;
use App\Models\Billing\Subscription;
use App\Models\Billing\SubscriptionItem;
use App\Models\License;
use App\Models\LicenseModule;
use App\Models\Module;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Ödenmiş hizmeti lisans yetkisine çevirir; `EntitlementResolver` davranışı değişmez, yalnız `license_modules`
 * satırları (`source=purchase`, süreli) ve lisans süresi/durumu yazılır. Tüm işlemler idempotenttir: aynı abonelik
 * durumu için yeniden çalıştırmak aynı sonucu verir.
 *
 * Yetki süresi = ödenmiş dönem sonu + tolerans günü (`billing.entitlement_grace_days`); ödeme gelmezse yetki bu
 * süre dolunca kendiliğinden düşer (yeni uzatma yapılmaz). Veri silinmez; ödeme gelince yetki geri açılır.
 */
final class EntitlementSync
{
    /** Faturalama tarafından askıya alınan lisansın durum gerekçesi (elle askıdan ayırt etmek için). */
    public const SUSPENSION_REASON_PREFIX = 'billing:';

    /** Abonelik için yetkinin bitiş anı: deneme bitişi veya ödenmiş dönem sonu + tolerans. */
    public function expiryFor(Subscription $subscription): CarbonImmutable
    {
        if ($subscription->status === SubscriptionStatus::Trialing && $subscription->trial_ends_at !== null) {
            return $subscription->trial_ends_at;
        }

        return $subscription->current_period_end->addDays((int) config('billing.entitlement_grace_days'));
    }

    /**
     * Aboneliğin güncel durumunu lisansa yansıtır: modül yetkileri, lisans süresi, (varsa) geçerli plan.
     * Askıya alınmış (faturalama kaynaklı) lisans geri açılır.
     */
    public function syncSubscription(Subscription $subscription): void
    {
        DB::transaction(function () use ($subscription): void {
            $license = $subscription->license_id === null ? null : License::query()->lockForUpdate()->find($subscription->license_id);

            if ($license === null) {
                return;
            }

            $expiry = $this->expiryFor($subscription);
            $now = CarbonImmutable::now();

            foreach ($subscription->items()->with('module')->get() as $item) {
                if ($item->kind === ItemKind::Plan) {
                    if ($item->status !== ItemStatus::Removed && $item->added_at->lte($now) && $license->plan_id !== $item->plan_id) {
                        $license->plan_id = $item->plan_id;
                    }

                    continue;
                }

                if ($item->status === ItemStatus::Removed) {
                    $this->expireItemGrant($item, $now);
                } elseif ($item->added_at->lte($now)) {
                    $this->grantModule($license, $item->module, $expiry, $item->id, null, 'subscription');
                }
            }

            $license->forceFill(['expires_at' => $expiry, 'source' => $subscription->status === SubscriptionStatus::Trialing ? GrantSource::Trial : GrantSource::Purchase]);

            if ($license->status === LicenseStatus::Suspended && str_starts_with((string) $license->status_reason, self::SUSPENSION_REASON_PREFIX)) {
                $license->forceFill(['status' => LicenseStatus::Active, 'status_reason' => null, 'status_changed_at' => $now]);
            }

            $license->save();
        });
    }

    /** Tek seferlik/ek modül kalemi için yetki yazar (abonelik dışı: süre `$expiresAt`, null = kalıcı). */
    public function grantModule(License $license, Module $module, ?CarbonInterface $expiresAt, ?int $subscriptionItemId, ?int $orderItemId, string $reason): LicenseModule
    {
        $grant = LicenseModule::query()->where('license_id', $license->id)->where('module_id', $module->id)->lockForUpdate()->first();
        $links = ['subscription_item_id' => $subscriptionItemId, 'order_item_id' => $orderItemId];

        if ($grant === null) {
            $grant = new LicenseModule;
            $grant->forceFill([
                'license_id' => $license->id,
                'module_id' => $module->id,
                'effect' => ModuleGrantEffect::Grant,
                'source' => GrantSource::Purchase,
                'reason' => $reason,
                'starts_at' => null,
                'expires_at' => $expiresAt,
            ] + $links)->save();

            return $grant;
        }

        // Elle verilmiş kalıcı yetkiyi satın alma kısaltamaz; süreli ise uzatılır, çıkarma (deny) kaydı satın almayla yeniden açılır.
        $keepsOwnExpiry = $grant->effect === ModuleGrantEffect::Grant && $grant->source !== GrantSource::Purchase && $grant->source !== GrantSource::Trial;

        $newExpiry = $expiresAt;

        if ($keepsOwnExpiry) {
            $current = $grant->expires_at;

            if ($current === null) {
                return $grant;
            }

            $newExpiry = $expiresAt !== null && $current->gt($expiresAt) ? $current : $expiresAt;
        }

        $grant->forceFill([
            'effect' => ModuleGrantEffect::Grant,
            'source' => $keepsOwnExpiry ? $grant->source : GrantSource::Purchase,
            'reason' => $reason,
            'starts_at' => null,
            'expires_at' => $newExpiry,
        ] + $links)->save();

        return $grant;
    }

    /**
     * İade/itiraz sonrası siparişin doğurduğu yetkiyi geri alır: ilgili satın alma satırlarının süresi şimdi biter;
     * sipariş yeni lisans doğurduysa lisans faturalama gerekçesiyle askıya alınır. Kayıtlar silinmez (geri açılabilir).
     */
    public function revokeForOrder(Order $order, string $reason): void
    {
        DB::transaction(function () use ($order, $reason): void {
            $now = CarbonImmutable::now();
            $itemIds = $order->items()->pluck('id');
            $subscriptionItemIds = $order->items()->whereNotNull('subscription_item_id')->pluck('subscription_item_id');

            LicenseModule::query()
                ->where('source', GrantSource::Purchase->value)
                ->where(fn ($query) => $query->whereIn('order_item_id', $itemIds)->orWhereIn('subscription_item_id', $subscriptionItemIds))
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', $now))
                ->get()
                ->each(fn (LicenseModule $grant) => $grant->forceFill(['expires_at' => $now, 'reason' => $reason])->save());

            $license = $this->licenseOf($order);

            if ($license !== null && $license->source === GrantSource::Purchase && in_array($order->type, [OrderType::NewSubscription, OrderType::OneTime, OrderType::Manual], true)) {
                $license->forceFill([
                    'status' => LicenseStatus::Suspended,
                    'status_reason' => self::SUSPENSION_REASON_PREFIX.$reason,
                    'status_changed_at' => $now,
                ])->save();
            }
        });
    }

    /** Anlaşmazlık lehe kapandığında yetkiyi yeniden yazar (abonelikli siparişte abonelikten, tek seferlikte kalemlerden). */
    public function restoreForOrder(Order $order): void
    {
        $subscription = $order->subscription_id === null ? null : Subscription::query()->find($order->subscription_id);

        if ($subscription !== null) {
            $this->syncSubscription($subscription);

            return;
        }

        $license = $this->licenseOf($order);

        if ($license === null) {
            return;
        }

        $order->items->each(function (OrderItem $item) use ($license): void {
            if ($item->kind === ItemKind::Module) {
                $this->grantModule($license, $item->module, null, null, $item->id, 'restored');
            }
        });

        if (str_starts_with((string) $license->status_reason, self::SUSPENSION_REASON_PREFIX)) {
            $license->forceFill(['status' => LicenseStatus::Active, 'status_reason' => null, 'status_changed_at' => now()])->save();
        }
    }

    /** Siparişin lisansı: doğrudan bağ ya da aboneliğin lisansı. */
    private function licenseOf(Order $order): ?License
    {
        $licenseId = $order->license_id ?? ($order->subscription_id === null ? null : Subscription::query()->whereKey($order->subscription_id)->value('license_id'));

        return $licenseId === null ? null : License::query()->whereKey($licenseId)->first();
    }

    /** Kaldırılan abonelik kaleminin yetkisini şimdi bitirir. */
    private function expireItemGrant(SubscriptionItem $item, CarbonInterface $now): void
    {
        LicenseModule::query()
            ->where('subscription_item_id', $item->id)
            ->where('source', GrantSource::Purchase->value)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', $now))
            ->get()
            ->each(fn (LicenseModule $grant) => $grant->forceFill(['expires_at' => $now, 'reason' => 'removed'])->save());
    }
}
