<?php

namespace App\Services\Billing\Portal;

use App\Enums\Licensing\LicenseStatus;
use App\Models\Billing\Subscription;
use App\Models\Customer;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Module;
use Illuminate\Support\Collection;

/**
 * Lisanslar sekmesinin görünüm verisi: her lisans bir kart. Yalnız okunur; lisans sunucusu modellerinden (lisans, alan adı bağı,
 * kurulum, modül yetkisi) türer ve hiçbir yazma yapmaz. Anahtar kartta maskelidir; tam anahtar yalnız iptal edilmemiş lisanslar
 * için ve kullanıcı isteğiyle açılan ayrı bir bölümde (`<details>`, JS'siz de çalışır) bulunur.
 */
final class PortalLicenseCards
{
    /** Maskelenen anahtar bölümlerinin sayısı (anahtarın son grubu ipucu olarak açık kalır). */
    private const MASKED_GROUPS = 4;

    /** Maske karakteri. */
    private const MASK = '•••••';

    public function __construct(private readonly PortalOverview $overview) {}

    /**
     * @return list<array{
     *     id: string, plan: string, status: array{label: string, variant: string}, masked: string, key: string|null,
     *     installations: list<array{domain: string, label: string|null, seen: string|null}>, modules: list<string>,
     *     term: array{kind: string, date: string|null, iso: string|null}, version: string|null,
     *     lastCheck: array{at: string|null, verdict: string|null}
     * }>
     */
    public function for(Customer $customer): array
    {
        $licenses = $this->overview->licenses($customer);
        $subscriptions = $this->subscriptionsByLicense($licenses);

        // Her lisansın açık modül anahtarları bir kez okunur; modül adları tüm kartlar için tek sorguyla çekilir.
        $keysByLicense = $licenses->mapWithKeys(fn (License $license): array => [$license->id => $license->entitlementKeys()]);
        $modules = $this->modulesByKey(array_values($keysByLicense->flatten()->unique()->all()));

        return array_values($licenses->map(fn (License $license): array => $this->card(
            $license,
            $subscriptions->get($license->id),
            array_values($modules->only($keysByLicense->get($license->id))->map(fn (Module $module): string => (string) $module->name)->all()),
        ))->all());
    }

    /**
     * @param  list<string>  $modules  Lisansın açık modüllerinin dildeki adları
     * @return array{
     *     id: string, plan: string, status: array{label: string, variant: string}, masked: string, key: string|null,
     *     installations: list<array{domain: string, label: string|null, seen: string|null}>, modules: list<string>,
     *     term: array{kind: string, date: string|null, iso: string|null}, version: string|null,
     *     lastCheck: array{at: string|null, verdict: string|null}
     * }
     */
    private function card(License $license, ?Subscription $subscription, array $modules): array
    {
        return [
            'id' => $license->public_id,
            'plan' => (string) $license->plan?->name,
            'status' => $this->status($license),
            'masked' => $this->mask($license),
            'key' => $license->status === LicenseStatus::Revoked ? null : $license->key,
            'installations' => array_values($license->activations->map(fn (LicenseActivation $activation): array => [
                'domain' => $activation->domain,
                'label' => $activation->installation?->label,
                'seen' => PortalFormat::dateTime($activation->last_seen_at),
            ])->all()),
            'modules' => $modules,
            'term' => $this->term($license, $subscription),
            'version' => $license->reported_version,
            'lastCheck' => [
                'at' => PortalFormat::dateTime($license->last_check_at),
                'verdict' => $license->last_check_verdict?->getLabel(),
            ],
        ];
    }

    /**
     * Durum rozeti: süresi dolmuş lisans, yönetici durumundan önce "süresi doldu" olarak görünür.
     *
     * @return array{label: string, variant: string}
     */
    private function status(License $license): array
    {
        if ($license->status === LicenseStatus::Active && $license->isExpired()) {
            return ['label' => __('site_customer_area.licenses.expired'), 'variant' => 'warning'];
        }

        return [
            'label' => $license->status->getLabel(),
            'variant' => match ($license->status) {
                LicenseStatus::Active => 'success',
                LicenseStatus::Suspended => 'warning',
                LicenseStatus::Revoked => 'destructive',
            },
        ];
    }

    /** "•••••-•••••-•••••-•••••-AB12C": son grup dışındakiler gizlidir. */
    private function mask(License $license): string
    {
        return implode('-', [...array_fill(0, self::MASKED_GROUPS, self::MASK), (string) $license->key_hint]);
    }

    /**
     * Verilen modül anahtarlarının kayıtları (katalog sırasıyla), anahtara göre indekslenmiş.
     *
     * @param  list<string>  $keys
     * @return Collection<string, Module>
     */
    private function modulesByKey(array $keys): Collection
    {
        if ($keys === []) {
            return collect();
        }

        return Module::query()->whereIn('key', $keys)->orderBy('sort_order')->orderBy('id')->get()->keyBy('key');
    }

    /**
     * Bitiş/yenileme bilgisi: canlı abonelik varsa dönem sonu (yenilenir ya da iptal edilmişse biter), yoksa lisansın kendi bitişi.
     *
     * @return array{kind: string, date: string|null, iso: string|null}
     */
    private function term(License $license, ?Subscription $subscription): array
    {
        if ($subscription !== null && $subscription->status->isLive()) {
            $kind = $subscription->cancel_at_period_end ? 'ends' : 'renews';

            return ['kind' => $kind, 'date' => PortalFormat::date($subscription->current_period_end), 'iso' => PortalFormat::iso($subscription->current_period_end)];
        }

        if ($license->expires_at !== null) {
            return ['kind' => $license->isExpired() ? 'expired' : 'expires', 'date' => PortalFormat::date($license->expires_at), 'iso' => PortalFormat::iso($license->expires_at)];
        }

        return ['kind' => 'none', 'date' => null, 'iso' => null];
    }

    /**
     * Lisans kimliği => en güncel abonelik (canlı olan öncelikli).
     *
     * @param  Collection<int, License>  $licenses
     * @return Collection<int, Subscription>
     */
    private function subscriptionsByLicense(Collection $licenses): Collection
    {
        if ($licenses->isEmpty()) {
            return collect();
        }

        return Subscription::query()
            ->whereIn('license_id', $licenses->pluck('id'))
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Subscription $subscription): int => $subscription->status->isLive() ? 1 : 0)
            ->keyBy('license_id');
    }
}
