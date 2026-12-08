<?php

namespace App\Services\Integration\Sweeps;

use App\Services\Comms\Transport\SmsGatewayManager;
use App\Services\Integration\Signals\SystemSignals;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * SMS sağlayıcısının kalan bakiyesini (sağlayıcı sorgulayabiliyorsa) saatte bir okur; eşik altındaysa yöneticilere bildirir.
 * Bakiye sorgulanamayan sürücülerde (günlük/sahte/yapılandırılmamış) sessizce geçilir.
 */
final class SmsBalanceSweep implements Sweep
{
    /** Bu değerin altı "bakiye düşük" sayılır (sağlayıcının birimi: kredi/adet). */
    private const LOW_BALANCE = 100;

    public function __construct(private readonly SmsGatewayManager $gateways, private readonly SystemSignals $signals) {}

    public function group(): SweepGroup
    {
        return SweepGroup::Hourly;
    }

    public function name(): string
    {
        return 'sms-balance';
    }

    public function run(CarbonImmutable $now): int
    {
        try {
            $balance = $this->gateways->driver()->balance();
        } catch (Throwable) {
            return 0;
        }

        if ($balance === null || ! is_numeric($balance) || (float) $balance >= self::LOW_BALANCE) {
            return 0;
        }

        $this->signals->smsBalanceLow($balance, (string) self::LOW_BALANCE, 'sms-balance-'.$now->toDateString());

        return 1;
    }
}
