<?php

namespace App\Services\Integration\Sweeps;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\MessageStatus;
use App\Models\Comms\OutboundMessage;
use App\Services\Integration\Signals\SystemSignals;
use Carbon\CarbonImmutable;

/**
 * Son saatin gönderim günlüğünden e-posta geri dönüş (bounce/şikayet) oranını ve SMS hata oranını ölçer; eşik aşılırsa
 * yöneticilere bildirir. Test gönderimleri ve henüz sonuçlanmamış (kuyrukta/gönderiliyor) kayıtlar orana girmez.
 */
final class MessageHealthSweep implements Sweep
{
    private const WINDOW_HOURS = 1;

    private const MAIL_MIN_MESSAGES = 20;

    private const MAIL_BOUNCE_THRESHOLD_PERCENT = 5;

    private const SMS_MIN_MESSAGES = 10;

    private const SMS_FAILURE_THRESHOLD_PERCENT = 30;

    /** @var list<MessageStatus> Sonuçlanmış sayılan durumlar. */
    private const SETTLED = [MessageStatus::Sent, MessageStatus::Delivered, MessageStatus::Failed, MessageStatus::Bounced, MessageStatus::Complained];

    public function __construct(private readonly SystemSignals $signals) {}

    public function group(): SweepGroup
    {
        return SweepGroup::Frequent;
    }

    public function name(): string
    {
        return 'message-health';
    }

    public function run(CarbonImmutable $now): int
    {
        return $this->mailBounces($now) + $this->smsFailures($now);
    }

    private function mailBounces(CarbonImmutable $now): int
    {
        [$total, $bad] = $this->counts(MessageChannel::Mail, [MessageStatus::Bounced, MessageStatus::Complained], $now);

        if ($total < self::MAIL_MIN_MESSAGES || $bad / $total * 100 < self::MAIL_BOUNCE_THRESHOLD_PERCENT) {
            return 0;
        }

        $this->signals->mailBounceRateHigh(round($bad / $total * 100, 1), self::MAIL_BOUNCE_THRESHOLD_PERCENT, 'mail-bounce-'.$now->format('Y-m-d-H'));

        return 1;
    }

    private function smsFailures(CarbonImmutable $now): int
    {
        [$total, $bad] = $this->counts(MessageChannel::Sms, [MessageStatus::Failed], $now);

        if ($total < self::SMS_MIN_MESSAGES || $bad / $total * 100 < self::SMS_FAILURE_THRESHOLD_PERCENT) {
            return 0;
        }

        $this->signals->smsFailureSpike(round($bad / $total * 100, 1), 'sms-failure-'.$now->format('Y-m-d-H'));

        return 1;
    }

    /**
     * @param  list<MessageStatus>  $badStatuses
     * @return array{0: int, 1: int} Sonuçlanmış toplam ve kötü sonuçlananların sayısı
     */
    private function counts(MessageChannel $channel, array $badStatuses, CarbonImmutable $now): array
    {
        $counts = OutboundMessage::query()
            ->where('channel', $channel)
            ->where('is_test', false)
            ->whereIn('status', self::SETTLED)
            ->where('created_at', '>=', $now->subHours(self::WINDOW_HOURS))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $bad = array_sum(array_map(fn (MessageStatus $status): int => (int) ($counts[$status->value] ?? 0), $badStatuses));

        return [(int) $counts->sum(), $bad];
    }
}
