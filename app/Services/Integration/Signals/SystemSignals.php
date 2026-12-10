<?php

namespace App\Services\Integration\Signals;

use App\Enums\Comms\NotificationEvent;
use App\Models\Api\PersonalAccessToken;
use App\Models\Api\WebhookEndpoint;
use App\Models\User;
use App\Services\Integration\SignalSender;

/**
 * Sistem, güvenlik ve geliştirici yüzeyi (API, webhook, SEO, PWA) bildirimleri. Eşik ve tekrar bastırma kararları
 * çağıran tarafta (`Sweeps`, `HealthSignalRouter`) verilir; burada yalnız olay + şablon değişkenleri + tekilleştirme hazırlanır.
 */
final class SystemSignals
{
    public function __construct(private readonly SignalSender $sender) {}

    /** Hesap hatalı girişler yüzünden kilitlendi (yöneticilere; hesap sahibine kendi kilit bildirimi ayrıca gider). */
    public function userLocked(User $user, string $dedupe): void
    {
        $this->sender->send(NotificationEvent::UserLocked, [
            'subject' => $user,
            'dedupe' => $dedupe,
            'data' => ['target_name' => $user->name],
        ]);
    }

    /** Sahip yetkisi komut satırından verildi: ayrıcalık yükseltmesi, güvenlik tarafı için kritik uyarı (sahiplere). */
    public function ownerGranted(User $user, string $dedupe): void
    {
        $this->sender->send(NotificationEvent::SecuritySentinelTamper, ['subject' => $user, 'dedupe' => $dedupe]);
    }

    public function queueFailuresHigh(int $failed, int $threshold, string $dedupe): void
    {
        $this->emit(NotificationEvent::SystemQueueFailuresHigh, $dedupe, ['failed_count' => (string) $failed, 'threshold' => (string) $threshold]);
    }

    public function schedulerStalled(string $lastSeenAt, string $dedupe): void
    {
        $this->emit(NotificationEvent::SystemSchedulerStalled, $dedupe, ['last_seen_at' => $lastSeenAt]);
    }

    public function diskSpaceLow(float $usagePercent, int $threshold, string $dedupe): void
    {
        $this->emit(NotificationEvent::SystemDiskSpaceLow, $dedupe, ['usage_percent' => (string) $usagePercent, 'threshold' => (string) $threshold]);
    }

    public function mailBounceRateHigh(float $ratePercent, int $threshold, string $dedupe): void
    {
        $this->emit(NotificationEvent::SystemMailBounceRateHigh, $dedupe, ['bounce_rate' => (string) $ratePercent, 'threshold' => (string) $threshold]);
    }

    public function smsBalanceLow(string $balance, string $threshold, string $dedupe): void
    {
        $this->emit(NotificationEvent::SystemSmsBalanceLow, $dedupe, ['balance' => $balance, 'threshold' => $threshold]);
    }

    public function smsFailureSpike(float $ratePercent, string $dedupe): void
    {
        $this->emit(NotificationEvent::SystemSmsFailureSpike, $dedupe, ['failure_rate' => (string) $ratePercent]);
    }

    public function signingKeyCheckFailed(string $fingerprint, string $reason, string $dedupe): void
    {
        $this->emit(NotificationEvent::SigningKeyCheckFailed, $dedupe, ['key.fingerprint' => $fingerprint, 'reason' => $reason]);
    }

    public function signingKeyRotationDue(string $fingerprint, int $ageDays, string $dedupe): void
    {
        $this->emit(NotificationEvent::SigningKeyRotationDue, $dedupe, ['key.fingerprint' => $fingerprint, 'key_age_days' => (string) $ageDays]);
    }

    /** Webhook uç noktası otomatik devre dışı kaldı (hata sınırı veya SSRF engeli). */
    public function webhookEndpointDisabled(WebhookEndpoint $endpoint): void
    {
        $this->sender->send(NotificationEvent::WebhookEndpointDisabled, [
            'subject' => $endpoint,
            'dedupe' => 'webhook-disabled-'.$endpoint->getKey().'-'.$endpoint->disabled_at?->getTimestamp(),
            'data' => ['endpoint.name' => $endpoint->name, 'reason' => (string) $endpoint->disabled_reason],
        ]);
    }

    /** API jetonunun süresi doluyor; `$bucket` eşik gününü (7, 3, 1) belirtir. Jeton sahibine gider. */
    public function apiTokenExpiring(PersonalAccessToken $token, User $owner, int $daysLeft, int $bucket): void
    {
        $this->sender->send(NotificationEvent::ApiTokenExpiring, [
            'subject' => $owner,
            'recipients' => [$owner],
            'dedupe' => 'api-token-expiring-'.$token->getKey().'-'.$bucket,
            'data' => [
                'token.name' => $token->name,
                'token.expires_at' => $token->expires_at?->toDateString() ?? '',
                'days_left' => (string) $daysLeft,
            ],
        ]);
    }

    public function apiTokenAbuseSuspected(string $tokenName, string $ip, int $attempts, string $dedupe): void
    {
        $this->emit(NotificationEvent::ApiTokenAbuseSuspected, $dedupe, ['token.name' => $tokenName, 'ip' => $ip, 'attempts' => (string) $attempts]);
    }

    public function securityTxtExpiring(string $expiresAt, int $daysLeft, string $dedupe): void
    {
        $this->emit(NotificationEvent::SeoSecurityTxtExpiring, $dedupe, ['expires_at' => $expiresAt, 'days_left' => (string) $daysLeft]);
    }

    public function seoAuditRegression(int $issueCount, string $dedupe): void
    {
        $this->emit(NotificationEvent::SeoAuditRegression, $dedupe, ['issue_count' => (string) $issueCount]);
    }

    public function pwaHealthDegraded(int $issueCount, string $dedupe): void
    {
        $this->emit(NotificationEvent::PwaHealthDegraded, $dedupe, ['issue_count' => (string) $issueCount]);
    }

    /**
     * Yönetici kitlesine giden sistem olayı.
     *
     * @param  array<string, string>  $data
     */
    private function emit(NotificationEvent $event, string $dedupe, array $data): void
    {
        $this->sender->send($event, ['dedupe' => $dedupe, 'data' => $data]);
    }
}
