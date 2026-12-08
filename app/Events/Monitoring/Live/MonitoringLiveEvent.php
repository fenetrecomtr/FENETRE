<?php

namespace App\Events\Monitoring\Live;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Panele giden canlı izleme sinyali. Yalnız KİMLİK ve durum bilgisi taşır (kayıt `public_id`'si, eski/yeni durum,
 * neden, an); kurulum adı, alan adı ya da müşteri bilgisi taşımaz. İstemci bileşenini yeniler ve ayrıntıyı sunucudan
 * yeniden yetkilendirilmiş olarak okur, böylece kanal sızsa bile veri sızmaz.
 *
 * Reverb'e doğrudan (kuyruksuz) gider; çağıran taraf (`LiveBroadcaster`) kesinti halinde hatayı yutar.
 */
final class MonitoringLiveEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /** Genel panel kanalı: `monitoring.view` izni olan yöneticiler. */
    public const CHANNEL = 'monitoring';

    /**
     * @param  string  $kind  `monitor.state`, `incident.opened`, `incident.resolved` ya da `component.state`
     * @param  string  $subject  Konu kaydının `public_id` değeri
     * @param  string|null  $monitorId  Kurulum olaylarında izleyicinin `public_id` değeri (izleyici kanalı için)
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $subject,
        public readonly ?string $from,
        public readonly ?string $to,
        public readonly ?string $reason,
        public readonly string $at,
        public readonly ?string $monitorId = null,
    ) {}

    /** @return list<Channel> */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel(self::CHANNEL)];

        if ($this->monitorId !== null) {
            $channels[] = new PrivateChannel(self::CHANNEL.'.monitor.'.$this->monitorId);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'monitoring.live';
    }

    /** @return array{kind: string, subject: string, from: string|null, to: string|null, reason: string|null, at: string} */
    public function broadcastWith(): array
    {
        return [
            'kind' => $this->kind,
            'subject' => $this->subject,
            'from' => $this->from,
            'to' => $this->to,
            'reason' => $this->reason,
            'at' => $this->at,
        ];
    }
}
