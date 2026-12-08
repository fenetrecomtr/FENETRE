<?php

namespace App\Events\Dashboard;

use App\Support\Dashboard\DashboardDomain;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * "Bu alandaki ölçümler değişti" sinyali. YALNIZ `{domain, epoch, kind}` taşır; veri taşımaz — istemci bileşenini
 * yeniler ve yeniden hesap sunucuda yeniden yetkilendirilir (yetki sızıntısı olmaz).
 */
class DashboardDomainChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public readonly DashboardDomain $domain,
        public readonly int $epoch,
        public readonly string $kind = 'changed',
    ) {}

    /** @return list<Channel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel($this->domain->channel())];
    }

    public function broadcastAs(): string
    {
        return 'dashboard.changed';
    }

    /** @return array{domain: string, epoch: int, kind: string} */
    public function broadcastWith(): array
    {
        return ['domain' => $this->domain->value, 'epoch' => $this->epoch, 'kind' => $this->kind];
    }
}
