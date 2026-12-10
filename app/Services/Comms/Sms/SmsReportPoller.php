<?php

namespace App\Services\Comms\Sms;

use App\Contracts\Comms\SmsGateway;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Models\Comms\OutboundMessage;
use App\Services\Comms\Transport\SmsGatewayManager;

/**
 * Teslim raporunu itmeyen sağlayıcılarda (örn. NetGSM) gönderilmiş ama henüz sonuçlanmamış SMS'lerin durumunu çeker
 * (`sms:poll-reports`). Yalnız son 3 günün `sent` mesajları sorulur; daha eskisi için sağlayıcı rapor tutmaz.
 */
class SmsReportPoller
{
    private const LOOKBACK_DAYS = 3;

    private const CHUNK = 100;

    public function __construct(
        private readonly SmsGatewayManager $gateways,
        private readonly SmsReportProcessor $processor,
    ) {}

    /**
     * Verilen sürücü için (yoksa kayıtlı tüm sürücüler için) rapor çeker: `auto` yönlendirmede mesajlar farklı
     * sağlayıcılardan gitmiş olabilir. Raporu bize iten sağlayıcılar atlanır.
     *
     * @return array{processed: int, ignored: int, duplicate: int}
     */
    public function poll(?SmsGateway $gateway = null): array
    {
        if ($gateway === null) {
            $totals = ['processed' => 0, 'ignored' => 0, 'duplicate' => 0];

            foreach ($this->gateways->names() as $name) {
                foreach ($this->poll($this->gateways->driver($name)) as $result => $count) {
                    $totals[$result] += $count;
                }
            }

            return $totals;
        }

        $totals = ['processed' => 0, 'ignored' => 0, 'duplicate' => 0];

        if ($gateway->supportsPush()) {
            return $totals;
        }

        OutboundMessage::query()
            ->where('channel', MessageChannel::Sms->value)
            ->where('driver', $gateway->name())
            ->where('status', MessageStatus::Sent->value)
            ->whereNotNull('provider_message_id')
            ->where('created_at', '>=', now()->subDays(self::LOOKBACK_DAYS))
            ->chunkById(self::CHUNK, function ($messages) use ($gateway, &$totals): void {
                $ids = array_values($messages->map(fn (OutboundMessage $message): string => (string) $message->provider_message_id)->unique()->all());

                foreach ($this->processor->process($gateway->name(), $gateway->fetchReports($ids)) as $result => $count) {
                    $totals[$result] += $count;
                }
            });

        return $totals;
    }
}
