/**
 * Genel site PWA istemcisi: hizmet çalışanını kaydeder ve güncel tutar. Yalnızca iyileştirmedir; JS yoksa site normal çalışır.
 *
 * Yapılandırma sunucunun <head> içine gömdüğü JSON'dur (`#pwa-config`, bkz. `views/pwa/site-head.blade.php`).
 * Yeni sürüm kendiliğinden devralmaz: çalışan kurulup beklemeye geçince tasarım sisteminin durum şeridi
 * (`x-ui.status-banner`, `resources/js/ds/navigation.js`) kayıttan "Yeni sürüm hazır" bilgisini kendisi okur ve "Yenile"
 * düğmesiyle SKIP_WAITING gönderir; burada o yüzeye ek bir arayüz kurulmaz.
 *
 * Çıkış ya da oturum sonlanması gibi durumlarda sayfa `pwa:clear` olayını gönderirse çalışanın tüm önbellekleri silinir;
 * `data-pwa-clear` taşıyan form (müşteri alanı ve hesap çıkış formları) gönderilirken bu olayı kendisi tetikler.
 */

/** Güncelleme denetim aralığı: sekme açık kaldıkça saatte bir. */
const UPDATE_CHECK_INTERVAL_MS = 60 * 60 * 1000;

/** @returns {{enabled: boolean, swUrl: string, scope: string}|null} */
function readConfig() {
    try {
        return JSON.parse(document.getElementById('pwa-config')?.textContent ?? 'null');
    } catch {
        return null;
    }
}

/** Etkin çalışana (yoksa sayfayı denetleyene) tüm önbellekleri silmesini söyler. */
function clearSiteCaches(registration) {
    const worker = registration.active ?? navigator.serviceWorker.controller;

    worker?.postMessage({ type: 'CLEAR_CACHES' });
}

async function start(config) {
    let registration;

    try {
        registration = await navigator.serviceWorker.register(config.swUrl, { scope: config.scope, updateViaCache: 'none' });
    } catch {
        // Kayıt başarısızsa (güvensiz bağlam, politika) site çalışansız, normal site olarak sürer.
        return;
    }

    if (!registration) {
        return;
    }

    const check = () => registration.update().catch(() => {});

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            check();
        }
    });
    window.setInterval(check, UPDATE_CHECK_INTERVAL_MS);
    window.addEventListener('pwa:clear', () => clearSiteCaches(registration));

    // Çıkış formu gönderilirken önbellek temizliği istenir: sonraki kullanıcı bir öncekinin sayfalarını göremez.
    document.addEventListener('submit', (event) => {
        if (event.target instanceof HTMLFormElement && event.target.hasAttribute('data-pwa-clear')) {
            window.dispatchEvent(new Event('pwa:clear'));
        }
    });
}

const config = readConfig();

if (config?.enabled && config.surface === 'site' && 'serviceWorker' in navigator) {
    // Kayıt, ilk boyamayı ve ilk etkileşimi geciktirmesin diye sayfa yüklendikten sonra yapılır.
    if (document.readyState === 'complete') {
        start(config);
    } else {
        window.addEventListener('load', () => start(config), { once: true });
    }
}
