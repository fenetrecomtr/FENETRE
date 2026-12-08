<?php

namespace App\Services\Integration\Sweeps;

use App\Models\Api\WebhookEndpoint;
use App\Services\Integration\Signals\SystemSignals;
use Carbon\CarbonImmutable;

/**
 * Hata sınırı ya da SSRF engeli yüzünden otomatik devre dışı kalan webhook uç noktalarını bildirir.
 * Elle devre dışı bırakma bildirilmez; aynı kapanış için tekrar gönderim tekilleştirme anahtarıyla bastırılır.
 */
final class WebhookDisabledSweep implements Sweep
{
    /** Kapanışın bu kadar saat öncesine kadar bakılır (zamanlayıcı uzun süre durduysa bile kaçırılmaz). */
    private const LOOKBACK_HOURS = 24;

    public function __construct(private readonly SystemSignals $signals) {}

    public function group(): SweepGroup
    {
        return SweepGroup::Frequent;
    }

    public function name(): string
    {
        return 'webhook-disabled';
    }

    public function run(CarbonImmutable $now): int
    {
        $sent = 0;

        WebhookEndpoint::query()
            ->where('is_active', false)
            ->whereNotNull('disabled_at')
            ->where('disabled_at', '>=', $now->subHours(self::LOOKBACK_HOURS))
            ->whereIn('disabled_reason', [WebhookEndpoint::DISABLED_FAILURES, WebhookEndpoint::DISABLED_SSRF])
            ->each(function (WebhookEndpoint $endpoint) use (&$sent): void {
                $this->signals->webhookEndpointDisabled($endpoint);
                $sent++;
            });

        return $sent;
    }
}
