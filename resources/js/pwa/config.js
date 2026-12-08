/**
 * PWA istemci yapılandırması: sunucunun <head> içine gömdüğü JSON (#pwa-config).
 * Yapılandırma yoksa (PWA kapalı) null döner ve hiçbir PWA özelliği başlatılmaz.
 */

let cached;

export function readConfig() {
    if (cached !== undefined) {
        return cached;
    }

    try {
        cached = JSON.parse(document.getElementById('pwa-config')?.textContent ?? 'null');
    } catch {
        cached = null;
    }

    return cached;
}
