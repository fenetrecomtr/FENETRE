/**
 * Service worker kaydı ve güncelleme akışı.
 *
 * Yeni sürüm kendiliğinden devralmaz (form ortasında yeniden yükleme veri kaybettirir): hazır olunca küçük bir
 * "Yeni sürüm hazır" çubuğu çıkar; "Yenile" dendiğinde bekleyen worker'a SKIP_WAITING gönderilir ve
 * denetleyici değişince sayfa yeniden yüklenir.
 */

import { element, icon } from './dom';

const UPDATE_CHECK_INTERVAL_MS = 60 * 60 * 1000;

export async function registerServiceWorker(config) {
    if (!('serviceWorker' in navigator)) {
        return;
    }

    let reloadRequested = false;

    navigator.serviceWorker.addEventListener('controllerchange', () => {
        if (reloadRequested) {
            window.location.reload();
        }
    });

    let registration;

    try {
        registration = await navigator.serviceWorker.register(config.swUrl, { scope: config.scope, updateViaCache: 'none' });
    } catch {
        // Kayıt başarısız olursa (ör. güvensiz bağlam) uygulama service worker'sız, normal site olarak çalışır.
        return;
    }

    // Bazı bağlamlarda (ör. politika ile engellenen kayıt) çağrı hata vermeden boş döner.
    if (!registration) {
        return;
    }

    const offerUpdate = (worker) => showUpdateBar(config, () => {
        reloadRequested = true;
        worker.postMessage({ type: 'SKIP_WAITING' });
    });

    if (registration.waiting && navigator.serviceWorker.controller) {
        offerUpdate(registration.waiting);
    }

    registration.addEventListener('updatefound', () => {
        const worker = registration.installing;

        worker?.addEventListener('statechange', () => {
            if (worker.state === 'installed' && navigator.serviceWorker.controller) {
                offerUpdate(worker);
            }
        });
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            registration.update().catch(() => {});
        }
    });
    window.setInterval(() => registration.update().catch(() => {}), UPDATE_CHECK_INTERVAL_MS);
}

/** Alt ortada güncelleme çubuğu (güvenli alan dolgulu). */
function showUpdateBar(config, onReload) {
    if (document.querySelector('.pwa-bar--update')) {
        return;
    }

    const reload = element('button', { type: 'button', class: 'pwa-bar__action' }, icon('arrow-path'), config.messages.reload);
    reload.addEventListener('click', onReload);

    document.body.append(element('div', { class: 'pwa-bar pwa-bar--update', role: 'status', 'aria-live': 'polite' },
        element('span', {}, config.messages.update_ready),
        reload));
}
