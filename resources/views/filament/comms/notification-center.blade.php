{{--
    Bildirim Merkezi. Yeni bildirim geldiğinde (Reverb özel kanalı) liste yenilenir; canlı bağlantı yoksa tablonun
    yoklaması (30 sn) devreye girer.
--}}
<x-filament-panels::page>
    <div
        x-data="{
            channel: @js($this->broadcastChannel()),
            event: '.Illuminate\\Notifications\\Events\\BroadcastNotificationCreated',
            handler: () => $wire.$refresh(),
            subscribe() {
                if (window.Echo) {
                    window.Echo.private(this.channel).listen(this.event, this.handler);
                }
            },
            init() {
                this.subscribe();
                window.addEventListener('EchoLoaded', () => this.subscribe(), { once: true });
            },
            destroy() {
                window.Echo?.private(this.channel).stopListening(this.event, this.handler);
            },
        }"
    ></div>

    {{ $this->table }}
</x-filament-panels::page>
