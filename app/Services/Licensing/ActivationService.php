<?php

namespace App\Services\Licensing;

use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\LicenseEndpoint;
use App\Enums\Licensing\LicenseStatus;
use App\Events\Monitoring\InstallationSeen;
use App\Models\License;
use App\Models\LicenseActivation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Lisansı alan adına bağlama kuralları (yalnızca `activate` bağlar; `check` ve güncelleme uçları bağlamaz).
 *
 * Bir lisans en çok `max_activations` AKTİF bağa sahip olur; bir alan adı aynı anda yalnızca tek lisansa aktif
 * bağlanır. Eşzamanlı isteklere karşı lisans satırı kilitlenir; veritabanındaki üretilmiş unique sütun son savunmadır.
 */
final class ActivationService
{
    /** `last_seen_at` yazımı en çok bu aralıkta bir yapılır (yazma yükünü sınırlar). */
    private const SEEN_THROTTLE_SECONDS = 60;

    /** Devralınan (süresi dolmuş/iptal) bağın bırakılma nedeni. */
    private const LAPSED_REASON = 'license_lapsed';

    public function __construct(
        private readonly InstallationLinker $installations,
        private readonly SharingMonitor $sharing,
        private readonly LicenseOptions $options,
    ) {}

    /**
     * Alan adını bağlar. Başarıda aktif bağı döndürür (idempotent: aynı alan adı tekrar bağlanınca yeni satır
     * açılmaz); slot dolu ya da alan adı başka lisansta aktifse null döner.
     */
    public function bind(License $license, string $domain, RequestContext $context): ?LicenseActivation
    {
        try {
            $activation = DB::transaction(fn (): ?LicenseActivation => $this->bindLocked($license, $domain, $context));
        } catch (UniqueConstraintViolationException) {
            // Yarış kaybedildi: başka istek alan adını aynı anda bağladı.
            $activation = null;
        }

        if ($activation === null) {
            $this->sharing->recordRejection($license, $domain);
        }

        return $activation;
    }

    /** Lisansın tüm aktif alan adı bağlarını bırakır (iptalde çağrılır); bırakılan bağ sayısını döndürür. */
    public function releaseAll(License $license, string $reason): int
    {
        $released = 0;

        foreach ($license->activations()->where('status', ActivationStatus::Active)->get() as $activation) {
            $this->release($activation, $reason);
            $released++;
        }

        return $released;
    }

    /**
     * Aktif bağın son görülme bilgisini (en çok dakikada bir) günceller ve kurulumun çağrı yaptığını izlemeye bildirir
     * (`InstallationSeen`). Olay her çağrıda fırlar; sıklık sınırı izleme tarafında (`PassiveSignalRecorder`) uygulanır.
     */
    public function touchSeen(LicenseActivation $activation, RequestContext $context, LicenseEndpoint $endpoint, ?string $reportedVersion = null): void
    {
        $stale = $activation->last_seen_at->diffInSeconds(now(), true) >= self::SEEN_THROTTLE_SECONDS;

        if ($stale || $reportedVersion !== null) {
            LicenseActivation::withoutTimestamps(fn () => $activation->forceFill(array_filter([
                'last_seen_at' => now(),
                'last_ip' => $context->ip,
                'reported_version' => $reportedVersion,
            ], fn ($value) => $value !== null))->saveQuietly());
        }

        if ($activation->isActive() && $activation->installation_id !== null) {
            InstallationSeen::dispatch($activation->installation, $endpoint->value, $activation->reported_version, $activation->status->value, now());
        }
    }

    private function bindLocked(License $license, string $domain, RequestContext $context): ?LicenseActivation
    {
        // Aynı lisans için eşzamanlı bağlamaları sıraya sokar.
        // Kilitli okumanın sonucu kullanılır: kilit beklerken lisans değişmiş (kapasite, silinme) olabilir.
        $license = License::query()->whereKey($license->getKey())->lockForUpdate()->first();

        if ($license === null) {
            return null;
        }

        // Kilitli okuma: çağıran işlem daha önce okuma yaptıysa (REPEATABLE READ anlık görüntüsü) düz bir okuma
        // sıra bekleyen eşzamanlı bağlamayı görmez ve `max_activations` aşılırdı; kilitli okuma son işlenen veriyi okur.
        $bindings = $license->activations()->lockForUpdate()->get();

        $existing = $bindings->firstWhere('domain', $domain);

        if ($existing?->isActive()) {
            return $this->refresh($existing, $context);
        }

        // Başka lisansta aktif alan adı: eşzamanlı yarışı veritabanındaki üretilmiş unique sütun yakalar.
        // İptal edilmiş, silinmiş ya da süresi (tolerans dahil) dolmuş lisansın bağı alan adını kilitli tutmaz:
        // yeni lisansa devredilirken bırakılır (aksi halde yenileme/yeniden satış elle müdahale gerektirirdi).
        $holder = LicenseActivation::query()
            ->where('domain', $domain)
            ->where('status', ActivationStatus::Active)
            ->where('license_id', '!=', $license->getKey())
            ->lockForUpdate()
            ->first();

        if ($holder !== null && $this->isLapsed($holder)) {
            $this->release($holder, self::LAPSED_REASON);
            $holder = null;
        }

        $takenElsewhere = $holder !== null;

        $activeCount = $bindings->filter(fn (LicenseActivation $binding): bool => $binding->isActive())->count();

        if ($takenElsewhere || $activeCount >= $license->max_activations) {
            return null;
        }

        $activation = $existing === null
            ? $license->activations()->create([
                'domain' => $domain,
                'status' => ActivationStatus::Active,
                'first_activated_at' => now(),
                'last_activated_at' => now(),
                'last_seen_at' => now(),
                'last_ip' => $context->ip,
                'activation_count' => 1,
            ])
            : $this->reactivate($existing, $context);

        $this->installations->link($license, $activation);

        return $activation;
    }

    /** Bağı `released` yapar; kayıt izlenebilirlik için kalır. */
    public function release(LicenseActivation $activation, string $reason): void
    {
        $activation->forceFill([
            'status' => ActivationStatus::Released,
            'released_at' => now(),
            'released_by' => auth()->id(),
            'release_reason' => $reason,
        ])->save();
    }

    /** Bağın lisansı artık alan adını tutamaz mı: iptal, silinmiş ya da süresi (yenileme toleransı dahil) dolmuş? */
    private function isLapsed(LicenseActivation $activation): bool
    {
        $license = License::withTrashed()->find($activation->license_id);

        if ($license === null || $license->trashed() || $license->status === LicenseStatus::Revoked) {
            return true;
        }

        return $license->expires_at !== null
            && $license->expires_at->copy()->addDays($this->options->renewalCourtesyDays())->lte(now());
    }

    /** Sıfırlanmış bağı yeniden etkinleştirir (geçmiş sayaç korunur). */
    private function reactivate(LicenseActivation $activation, RequestContext $context): LicenseActivation
    {
        $activation->forceFill([
            'status' => ActivationStatus::Active,
            'last_activated_at' => now(),
            'last_seen_at' => now(),
            'last_ip' => $context->ip,
            'activation_count' => $activation->activation_count + 1,
            'released_at' => null,
            'released_by' => null,
            'release_reason' => null,
        ])->save();

        return $activation;
    }

    /** Zaten aktif bağın görülme bilgisini tazeler; `activation_count` DEĞİŞMEZ (idempotentlik). */
    private function refresh(LicenseActivation $activation, RequestContext $context): LicenseActivation
    {
        LicenseActivation::withoutTimestamps(fn () => $activation->forceFill([
            'last_activated_at' => now(),
            'last_seen_at' => now(),
            'last_ip' => $context->ip,
        ])->saveQuietly());

        return $activation;
    }
}
