/**
 * Canlı izleme panosu (Alpine bileşeni `monitoringLive`).
 *
 * Sunucu, `monitoring` özel kanalına yalnız "bir şey değişti" sinyali yollar (kimlik + durum; kurulum verisi yok).
 * Burada her sinyal Livewire bileşenini yenilemeye çevrilir ve veri sunucudan yeniden, yetkili okunur. Bağlantı
 * kopukken (ya da Reverb hiç yapılandırılmamışken) bileşen kendiliğinden yoklamaya düşer; bağlantı varken yoklama
 * yalnız güvenlik ağıdır. Tarayıcı Notification API'si KULLANILMAZ.
 *
 * Bağlantı kopukken yoklama aralığının tek kaynağı sunucudur: görünüm `data-poll-fallback-ms` ile verir (`LiveBoard::POLL_FALLBACK_SECONDS`).
 *
 * Echo ve bağlantı durumu `realtime.js` tarafından kurulur; bu dosya onların yayınladığı olayları dinler.
 */

const CHANNEL = 'monitoring';
const EVENT = '.monitoring.live';
const MIN_REFRESH_GAP_MS = 1000;
const POLL_BASELINE_MS = 90000;

/** Alpine bileşenini kaydeder. */
function register() {
    window.Alpine.data('monitoringLive', () => ({
        /** `connected`, `connecting` ya da `unavailable` (realtime.js ile aynı sözlük). */
        state: document.documentElement.dataset.realtime ?? 'unavailable',
        lastRefresh: 0,
        timer: null,
        subscribed: false,
        destroyed: false,
        abort: null,

        init() {
            // Tüm dinleyiciler tek denetleyiciye bağlıdır; `destroy()` hepsini birden kaldırır.
            this.abort = new AbortController();
            const { signal } = this.abort;

            window.addEventListener('panel-realtime-state', (event) => {
                this.state = event.detail.state;
                this.schedulePolling();
            }, { signal });

            // Echo henüz kurulmadıysa kurulunca abone ol.
            window.addEventListener('EchoLoaded', () => this.subscribe(), { signal });
            this.subscribe();

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    this.refresh();
                }
            }, { signal });

            this.schedulePolling();
        },

        /** Özel kanala bir kez abone olur; sinyal gelince yeniler. */
        subscribe() {
            if (this.destroyed || this.subscribed || !window.Echo) {
                return;
            }

            this.subscribed = true;
            window.Echo.private(CHANNEL).listen(EVENT, () => this.refresh());
        },

        /** Bileşeni yeniler (saniyede en çok bir kez; sekme görünürken). */
        refresh() {
            const now = Date.now();

            if (document.visibilityState !== 'visible' || now - this.lastRefresh < MIN_REFRESH_GAP_MS) {
                return;
            }

            this.lastRefresh = now;
            this.$wire.$refresh();
        },

        /** Bağlantı durumuna göre yoklama aralığını ayarlar. */
        schedulePolling() {
            if (this.destroyed) {
                return;
            }

            const fallbackMs = Number(this.$el.dataset.pollFallbackMs);

            if (!(fallbackMs > 0)) {
                return;
            }

            clearInterval(this.timer);
            this.timer = setInterval(() => this.refresh(), this.state === 'connected' ? POLL_BASELINE_MS : fallbackMs);
        },

        /** Bileşen DOM'dan çıkınca dinleyici, yoklama ve kanal aboneliğini bırakır. */
        destroy() {
            this.destroyed = true;
            this.abort?.abort();
            clearInterval(this.timer);
            this.timer = null;

            if (this.subscribed) {
                window.Echo?.private(CHANNEL).stopListening(EVENT);
            }
        },
    }));
}

// Alpine henüz başlamadıysa `alpine:init` olayını bekler; başlamışsa hemen kaydeder.
if (window.Alpine) {
    register();
} else {
    document.addEventListener('alpine:init', register);
}
