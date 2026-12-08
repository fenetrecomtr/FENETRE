/**
 * Aygıt algısı: <html> üzerine data-device (tv | touch | desktop) ve data-display-mode yazar.
 * CSS (pwa.css) ve TV gezinme modülü bu özniteliklere dayanır.
 */

import { isStandalone } from './dom';

const TV_USER_AGENT = /SMART-TV|SmartTV|Tizen|Web0S|WebOS|AFTS|AFTM|BRAVIA|HbbTV|CrKey|Android.*TV|NetCast/i;
const TV_STORAGE_KEY = 'pwa:tv';

/** TV kipi: ayar (on/off) önceliklidir; auto'da UA ya da ?tv=1 (oturum boyunca hatırlanır). */
function detectTv(tvMode) {
    if (tvMode === 'on') {
        return true;
    }

    if (tvMode === 'off') {
        return false;
    }

    try {
        if (new URLSearchParams(window.location.search).get('tv') === '1') {
            sessionStorage.setItem(TV_STORAGE_KEY, '1');
        }

        return sessionStorage.getItem(TV_STORAGE_KEY) === '1' || TV_USER_AGENT.test(navigator.userAgent);
    } catch {
        return TV_USER_AGENT.test(navigator.userAgent);
    }
}

/** Öznitelikleri yazar; TV algılandıysa true döner. */
export function applyDevice(config) {
    const root = document.documentElement;
    const isTv = detectTv(config.tvMode);

    root.dataset.device = isTv ? 'tv' : (window.matchMedia('(pointer: coarse)').matches ? 'touch' : 'desktop');

    const syncDisplayMode = () => {
        root.dataset.displayMode = isStandalone() ? 'standalone' : 'browser';
    };

    syncDisplayMode();
    window.matchMedia('(display-mode: standalone)').addEventListener('change', syncDisplayMode);

    return isTv;
}
