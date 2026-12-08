/**
 * Gerçek zamanlı Kontrol Paneli akışı.
 *
 * Sunucu yalnız "bu alan değişti" sinyali yayınlar (`{domain, epoch, kind}`; veri taşımaz). Burada her sinyal Livewire
 * bileşenlerine `dashboard-domain-changed` olayı olarak iletilir; bileşen kendi alanına aitse yeniler ve yeniden
 * hesap sunucuda yeniden yetkilendirilir. `domain: '*'` tüm alanları yeniler (yoklama).
 *
 * Reverb kapalıysa ya da ulaşılamıyorsa kendiliğinden yoklamaya düşülür; bağlantı varken yoklama yalnız güvenlik
 * ağıdır. Tarayıcı bildirim (Notification) API'si KULLANILMAZ: bildirimler uygulamanın kendi bildirim merkezindedir.
 *
 * Yapılandırma `<meta name="panel-realtime">` içinde gelir (bkz. `App\Support\Dashboard\Realtime\RealtimeClientConfig`).
 */

import { createSignalGate } from './realtime-signals.js';

const STATES = { connected: 'connected', connecting: 'connecting', unavailable: 'unavailable' };
const MIN_DISPATCH_GAP_MS = 1000;
const RECONNECT_BASE_MS = 1000;
const RECONNECT_MAX_MS = 30000;

/** Sayfaya gömülü yapılandırmayı okur; yoksa (örn. giriş sayfası) null. */
function readConfig() {
    const meta = document.querySelector('meta[name="panel-realtime"]');

    if (!meta) {
        return null;
    }

    try {
        return JSON.parse(meta.content);
    } catch {
        return null;
    }
}

/** Mevcut bağlantı durumunu belge ve pencereye yansıtır (durum noktası bileşeni bunu dinler). */
function publishState(state) {
    document.documentElement.dataset.realtime = state;
    window.dispatchEvent(new CustomEvent('panel-realtime-state', { detail: { state } }));
}

/** Livewire bileşenlerine alan değişimi sinyalini iletir; birleştirme kuralları `realtime-signals.js` içindedir. */
const notifyDomainChanged = createSignalGate({
    gapMs: MIN_DISPATCH_GAP_MS,
    dispatch: (domain, epoch) => window.Livewire?.dispatch('dashboard-domain-changed', { domain, epoch }),
});

/** Sekme görünürken, verilen aralıkla (saniye) tüm alanları yenileyen yoklama; durum değişince aralık güncellenir. */
function startPolling(config) {
    let timer = null;
    let state = STATES.unavailable;

    const intervalSeconds = () => (state === STATES.connected ? config.pollBaselineSeconds : config.pollFallbackSeconds);

    const schedule = () => {
        clearInterval(timer);
        timer = setInterval(() => {
            if (document.visibilityState === 'visible') {
                notifyDomainChanged('*');
            }
        }, intervalSeconds() * 1000);
    };

    window.addEventListener('panel-realtime-state', (event) => {
        state = event.detail.state;
        schedule();
    });

    // Sekmeye dönünce hemen bir yenileme.
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            notifyDomainChanged('*');
        }
    });

    schedule();
}

/** Echo'yu kurar, izinli kanallara abone olur, bağlantı durumunu izler. */
async function connect(config) {
    const [{ default: Echo }, { default: Pusher }] = await Promise.all([import('laravel-echo'), import('pusher-js')]);

    window.Pusher = Pusher;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const secure = config.scheme === 'https';

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: config.key,
        wsHost: config.host,
        wsPort: config.port,
        wssPort: config.port,
        forceTLS: secure,
        enabledTransports: ['ws', 'wss'],
        authEndpoint: '/broadcasting/auth',
        auth: { headers: csrf ? { 'X-CSRF-TOKEN': csrf } : {} },
    });

    // Filament bildirim merkezi kendi kanalını bu olay üzerine dinler.
    window.dispatchEvent(new CustomEvent('EchoLoaded'));

    for (const channel of config.channels) {
        window.Echo.private(channel).listen('.dashboard.changed', (event) => notifyDomainChanged(event.domain, event.epoch));
    }

    const pusher = window.Echo.connector.pusher;
    let attempts = 0;

    pusher.connection.bind('state_change', ({ current }) => {
        if (current === 'connected') {
            attempts = 0;
            publishState(STATES.connected);
            // Kopukken kaçırılan sinyaller için bağlanınca bir kez yenile.
            notifyDomainChanged('*');
        } else if (current === 'connecting') {
            publishState(STATES.connecting);
        } else {
            publishState(STATES.unavailable);
        }
    });

    // Bağlantı koparsa üstel geri çekilme ve rastgelelikle (jitter) yeniden dene.
    pusher.connection.bind('unavailable', () => {
        const delay = Math.min(RECONNECT_MAX_MS, RECONNECT_BASE_MS * 2 ** attempts++) * (0.75 + Math.random() * 0.5);
        setTimeout(() => pusher.connect(), delay);
    });
}

const config = readConfig();

if (config) {
    publishState(config.enabled ? STATES.connecting : STATES.unavailable);
    startPolling(config);

    if (config.enabled) {
        connect(config).catch(() => publishState(STATES.unavailable));
    }
}
