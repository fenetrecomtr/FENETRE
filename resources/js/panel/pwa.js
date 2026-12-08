/**
 * Yönetim paneli PWA girişi: service worker, kurulum istemi, bağlantı durumu, tema rengi ve aygıt algısı.
 * Yapılandırma sunucudan gelir (#pwa-config); PWA kapalıysa hiçbir şey başlatılmaz.
 */

import '../pwa/pwa.css';
import './pwa.css';
import { readConfig } from '../pwa/config';
import { applyDevice } from '../pwa/device';
import { syncThemeColor } from '../pwa/theme-color';
import { watchConnection } from '../pwa/connection';
import { setupInstall } from '../pwa/install';
import { registerServiceWorker } from '../pwa/register';

/** Filament'in viewport metasını çentikli ekranlar için `viewport-fit=cover` ile genişletir (satır içi betik CSP'ye aykırı olurdu). */
function extendViewport() {
    document.querySelector('meta[name="viewport"]')?.setAttribute('content', 'width=device-width, initial-scale=1, viewport-fit=cover');
}

/** Sayfa ömrü boyunca tek sefer çalışır (Livewire gezintilerinde betik yeniden yürütülmez; bayrak koruması). */
function boot() {
    const config = readConfig();

    if (!config?.enabled || window.__pwaBooted) {
        return;
    }

    window.__pwaBooted = true;

    extendViewport();

    if (applyDevice(config)) {
        import('../pwa/tv-navigation').then(({ enableTvNavigation }) => enableTvNavigation());
    }

    syncThemeColor(config);
    watchConnection(config);
    setupInstall(config);
    registerServiceWorker(config);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
