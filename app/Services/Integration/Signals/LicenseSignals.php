<?php

namespace App\Services\Integration\Signals;

use App\Enums\Comms\NotificationEvent;
use App\Enums\Licensing\ActivationStatus;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseModuleRequest;
use App\Models\LicenseRelease;
use App\Services\Integration\SignalSender;

/**
 * Lisans sunucusu olaylarının bildirim karşılıkları: verilen, etkinleşen, süresi dolan, askıya alınan lisanslar,
 * modül talepleri ve yayın hattı. Her metot tek bir katalog olayını, tekilleştirme anahtarıyla birlikte gönderir.
 */
final class LicenseSignals
{
    public function __construct(private readonly SignalSender $sender) {}

    /** Yeni lisans verildi (müşteriye). */
    public function issued(License $license): void
    {
        $this->sender->send(NotificationEvent::LicenseIssued, $this->context($license, 'issued-'.$license->public_id, [
            'plan.name' => (string) $license->plan?->name,
            'license.expires_at' => $this->date($license),
        ]));
    }

    /** Lisans bir alan adına ilk kez bağlandı (müşteriye). */
    public function activated(LicenseActivation $activation): void
    {
        $license = $activation->license;

        if ($license === null) {
            return;
        }

        $this->sender->send(NotificationEvent::LicenseActivated, $this->context($license, 'activated-'.$activation->public_id, [
            'installation.domain' => $activation->domain,
        ]));
    }

    /** Lisansın bitiş tarihi yaklaşıyor (müşteri ve yöneticilere); `$bucket` eşik gününü (30, 14, 7, 1) belirtir. */
    public function expiring(License $license, int $daysLeft, int $bucket): void
    {
        $this->sender->send(NotificationEvent::LicenseExpiring, $this->context($license, 'expiring-'.$license->public_id.'-'.$bucket.'-'.$license->expires_at?->getTimestamp(), [
            'plan.name' => (string) $license->plan?->name,
            'license.expires_at' => $this->date($license),
            'license.days_left' => (string) $daysLeft,
        ]));
    }

    /** Lisansın süresi doldu (müşteri ve yöneticilere). */
    public function expired(License $license): void
    {
        $this->sender->send(NotificationEvent::LicenseExpired, $this->context($license, 'expired-'.$license->public_id.'-'.$license->expires_at?->getTimestamp(), [
            'plan.name' => (string) $license->plan?->name,
            'license.expires_at' => $this->date($license),
        ]));
    }

    /** Paylaşım şüphesiyle lisans farklı alan adlarında reddedildi (yöneticilere). */
    public function domainConflict(License $license, string $domains, string $dedupe): void
    {
        $this->sender->send(NotificationEvent::LicenseDomainConflict, $this->context($license, 'domain-conflict-'.$license->public_id.'-'.$dedupe, ['domain' => $domains]));
    }

    /** Etkinleştirme hakkı doldu ve yeni bir alan adı reddedildi (müşteri ve yöneticilere). */
    public function activationLimitReached(License $license, string $dedupe): void
    {
        $this->sender->send(NotificationEvent::LicenseActivationLimitReached, $this->context($license, 'activation-limit-'.$license->public_id.'-'.$dedupe, [
            'limit' => (string) $license->max_activations,
        ]));
    }

    /** Paylaşım tespiti lisansı otomatik askıya aldı (müşteri ve yöneticilere). */
    public function suspended(License $license, string $reason): void
    {
        $this->sender->send(NotificationEvent::LicenseSuspended, $this->context($license, 'suspended-'.$license->public_id.'-'.$license->status_changed_at?->getTimestamp(), ['reason' => $reason]));
    }

    /** ERP kurulumu lisansında olmayan bir modül istedi (yöneticilere). */
    public function moduleRequested(LicenseModuleRequest $request): void
    {
        $license = $request->license;

        if ($license === null) {
            return;
        }

        $domain = $license->activations()->where('status', ActivationStatus::Active)->latest('last_seen_at')->value('domain');

        $this->sender->send(NotificationEvent::LicenseModuleRequested, [
            'subject' => $request,
            'dedupe' => 'module-requested-'.$request->public_id,
            'data' => [
                'customer.name' => (string) $license->customer?->name,
                'module.name' => (string) $request->module?->name,
                'installation.domain' => (string) $domain,
            ],
        ]);
    }

    /** Başarısız lisans denetimi oranı arttı (yöneticilere). */
    public function checkFailureSpike(int $failurePercent, int $windowMinutes, string $dedupe): void
    {
        $this->sender->send(NotificationEvent::LicenseCheckFailureSpike, [
            'dedupe' => 'check-failure-spike-'.$dedupe,
            'data' => ['failure_rate' => (string) $failurePercent, 'window_minutes' => (string) $windowMinutes],
        ]);
    }

    /** Sürüm yayınlandı: yöneticilere (müşterilere `NotifyReleaseCustomers` işi gönderir). */
    public function releasePublished(LicenseRelease $release): void
    {
        $this->sender->send(NotificationEvent::ReleasePublished, [
            'subject' => $release,
            'dedupe' => 'release-published-'.$release->public_id,
            'data' => $this->releaseData($release),
        ]);
    }

    /** Sürüm geri çekildi: yöneticilere (müşterilere `NotifyReleaseCustomers` işi gönderir). */
    public function releaseWithdrawn(LicenseRelease $release): void
    {
        $this->sender->send(NotificationEvent::ReleaseWithdrawn, [
            'subject' => $release,
            'dedupe' => 'release-withdrawn-'.$release->public_id,
            'data' => $this->releaseData($release) + ['reason' => (string) $release->withdrawn_reason],
        ]);
    }

    /**
     * Tek müşteriye sürüm bildirimi (yalnız müşteri kitlesi; yöneticiler `release*` metotlarıyla ayrıca bilgilendirilir).
     */
    public function releaseForCustomer(NotificationEvent $event, LicenseRelease $release, License $license): void
    {
        $this->sender->send($event, $this->context($license, $event->value.'-'.$release->public_id.'-'.$license->customer_id, $this->releaseData($release) + [
            'reason' => (string) $release->withdrawn_reason,
        ]));
    }

    /**
     * @param  array<string, string>  $data
     * @return array<string, mixed>
     */
    private function context(License $license, string $dedupe, array $data = []): array
    {
        $customer = $license->customer;

        return [
            'customer' => $customer,
            'subject' => $license,
            'dedupe' => $dedupe,
            'data' => $data + ['customer.name' => (string) $customer?->name, 'license.hint' => (string) $license->key_hint],
        ];
    }

    /** @return array<string, string> */
    private function releaseData(LicenseRelease $release): array
    {
        return [
            'release.version' => $release->version,
            'release.channel' => (string) $release->channel,
            'release.notes' => (string) $release->release_notes,
        ];
    }

    private function date(License $license): string
    {
        return $license->expires_at?->toDateString() ?? '';
    }
}
