<?php

namespace App\Services\Licensing;

use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseEndpoint;
use App\Models\License;
use Carbon\CarbonInterface;

/**
 * Uç noktaların iş akışı: çözümle, yan etkileri uygula, ERP istemci sözleşmesindeki cevap yükünü kur.
 * Yük imzalanmadan döner; imzayı denetleyici `AnswerSigner` ile yapar. Alan sırası sabittir ve alan adı
 * istekteki haliyle aynen yankılanır (istemci büyük/küçük harf duyarsız karşılaştırır).
 */
final class LicenseAnswerService
{
    public function __construct(
        private readonly LicenseResolver $resolver,
        private readonly EntitlementResolver $entitlements,
        private readonly ActivationService $activations,
        private readonly ModuleRequestService $moduleRequests,
        private readonly LicenseKeyGenerator $keys,
        private readonly LicenseOptions $options,
    ) {}

    /** `activate`: alan adını bağlar ve lisans durumunu bildirir. */
    public function activate(string $key, string $domain, RequestContext $context): Answer
    {
        return $this->licenseStatus(LicenseEndpoint::Activate, $key, $domain, $context);
    }

    /** `check`: bağlamaz; yalnızca lisansın ve alan adı bağının durumunu bildirir. */
    public function check(string $key, string $domain, RequestContext $context): Answer
    {
        return $this->licenseStatus(LicenseEndpoint::Check, $key, $domain, $context);
    }

    /** `module/request`: aktif lisans için modül talebi açar ve satın alma adresini döndürür. */
    public function moduleRequest(string $key, string $domain, string $module, RequestContext $context): Answer
    {
        $resolution = $this->resolver->resolve($key, $domain, LicenseEndpoint::ModuleRequest, $context);
        $payload = $this->envelope(LicenseEndpoint::ModuleRequest, $resolution, $key, $domain);

        if ($resolution->isActive()) {
            $this->activations->touchSeen($resolution->activation, $context, LicenseEndpoint::ModuleRequest);

            $payload['module'] = $module;
            $url = $this->moduleRequests->request($resolution->license, $module, $context);

            if ($url !== null) {
                $payload['url'] = $url;
            }
        }

        return new Answer($this->withNonce($payload, $context), CheckOutcome::from($resolution->verdict->value), $resolution->license, $resolution->activation);
    }

    private function licenseStatus(LicenseEndpoint $endpoint, string $key, string $domain, RequestContext $context): Answer
    {
        $resolution = $this->resolver->resolve($key, $domain, $endpoint, $context);
        $license = $resolution->license;
        $payload = $this->envelope($endpoint, $resolution, $key, $domain);

        $payload['entitlements'] = $resolution->isActive() ? $this->entitlements->keysFor($license) : [];
        $payload['expires_at'] = $resolution->isActive() ? $this->effectiveEnd($license)?->utc()->toIso8601String() : null;
        $payload['grace_ends_at'] = $resolution->isActive() ? $this->graceEndsAt($license) : null;

        if ($license !== null) {
            $this->recordCheck($license, $resolution->verdict->value);
        }

        if ($resolution->activation !== null) {
            $this->activations->touchSeen($resolution->activation, $context, $endpoint);
        }

        return new Answer($this->withNonce($payload, $context), CheckOutcome::from($resolution->verdict->value), $license, $resolution->activation);
    }

    /**
     * Ortak başlık alanları. `key_hash` istemcinin gönderdiği anahtarın özetidir (istemci bunu kendi
     * hesabıyla karşılaştırır); `domain` istekteki değerdir.
     *
     * @return array<string, mixed>
     */
    private function envelope(LicenseEndpoint $endpoint, Resolution $resolution, string $key, string $domain): array
    {
        return [
            'action' => $endpoint->value,
            'status' => $resolution->verdict->value,
            'key_hash' => $this->keys->hash($key),
            'domain' => $domain,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function withNonce(array $payload, RequestContext $context): array
    {
        if ($context->nonce !== null) {
            $payload['nonce'] = $context->nonce;
        }

        return $payload;
    }

    /** Geçerli bitiş: lisans süresi dolduysa yenileme toleransı (courtesy) günleri eklenmiş bitiş; yoksa `expires_at`. */
    private function effectiveEnd(License $license): ?CarbonInterface
    {
        if ($license->expires_at === null) {
            return null;
        }

        return $license->expires_at->isPast()
            ? $license->expires_at->copy()->addDays($this->options->renewalCourtesyDays())
            : $license->expires_at;
    }

    /** Kayan tolerans penceresi: `min(şimdi + tolerans günü, bitiş)`; bitiş yoksa yalnızca tolerans. */
    private function graceEndsAt(License $license): string
    {
        $grace = now()->addDays($license->grace_days ?? $this->options->defaultGraceDays());

        $end = $this->effectiveEnd($license);

        if ($end !== null && $end->lt($grace)) {
            $grace = $end;
        }

        return $grace->copy()->utc()->toIso8601String();
    }

    /** Lisansın son kontrol bilgisini yazar (liste ve izleme için önbellek; kaynağı istek günlüğüdür). */
    private function recordCheck(License $license, string $verdict): void
    {
        License::withoutTimestamps(fn () => $license->forceFill([
            'last_check_at' => now(),
            'last_check_verdict' => $verdict,
        ])->saveQuietly());
    }
}
