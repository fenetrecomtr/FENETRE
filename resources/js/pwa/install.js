/**
 * Kurulum istemi.
 *  - Chromium: beforeinstallprompt yakalanır; [data-pwa-install] düğmeleri ve (bir kez, kapatılabilir) kurulum
 *    kartı görünür, tıklamada sistem istemi açılır.
 *  - iOS/iPadOS Safari ve macOS Safari: programatik istem yoktur; düğme adım adım yönerge penceresi açar.
 *  - Yüklü uygulamada (standalone) hiçbir kurulum öğesi görünmez.
 * Tarayıcı Notification API'si kullanılmaz.
 */

import { element, icon, isStandalone } from './dom';

const DISMISS_KEY = 'pwa:install-dismissed';
const DISMISS_DAYS = 14;
const DAY_MS = 24 * 60 * 60 * 1000;

const userAgent = navigator.userAgent;
const isIos = /iPhone|iPad|iPod/i.test(userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
const isMacSafari = !isIos && /Macintosh/i.test(userAgent) && /Safari/i.test(userAgent) && !/Chrome|Chromium|Edg|OPR|Firefox/i.test(userAgent);

let deferredPrompt = null;
let installed = isStandalone();

export function setupInstall(config) {
    if (installed) {
        return;
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredPrompt = event;
        syncInstallButtons();
        offerInstallCard(config);
    });

    window.addEventListener('appinstalled', () => {
        installed = true;
        deferredPrompt = null;
        syncInstallButtons();
        document.querySelector('.pwa-bar--install')?.remove();
    });

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-pwa-install]')) {
            event.preventDefault();
            install(config);
        }
    });

    // Livewire yeniden çizimleri [hidden] durumunu sıfırlayabilir: değişiklikte düğmeler tekrar eşitlenir.
    watchInstallButtons();
    syncInstallButtons();

    if (isIos || isMacSafari) {
        offerInstallCard(config);
    }
}

/**
 * Livewire yeniden çizimlerinde [data-pwa-install] düğmeleri eklenebilir ya da [hidden] durumu sıfırlanabilir.
 * Yalnızca bu düğmeleri ilgilendiren değişiklikler dinlenir ve eşitleme kare başına en çok bir kez yapılır.
 */
function watchInstallButtons() {
    const selector = '[data-pwa-install]';
    const isRelevant = (node) => node.nodeType === Node.ELEMENT_NODE && (node.matches(selector) || node.querySelector(selector) !== null);
    let scheduled = false;

    new MutationObserver((mutations) => {
        const relevant = mutations.some((mutation) => mutation.type === 'attributes'
            ? mutation.target.matches(selector)
            : [...mutation.addedNodes].some(isRelevant));

        if (relevant && !scheduled) {
            scheduled = true;
            requestAnimationFrame(() => {
                scheduled = false;
                syncInstallButtons();
            });
        }
    }).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['hidden'] });
}

/** Kurulum mümkün mü: Chromium'da istem yakalandıysa, Safari'de yönerge gösterilebiliyorsa. */
function canInstall() {
    return !installed && (deferredPrompt !== null || isIos || isMacSafari);
}

function syncInstallButtons() {
    const available = canInstall();

    document.querySelectorAll('[data-pwa-install]').forEach((button) => {
        if (button.hidden === available) {
            button.hidden = !available;
        }
    });

    // Kurulum artık mümkün değilse (istem kullanıldı ya da uygulama kuruldu) kart da kalmaz.
    if (!available) {
        document.querySelector('.pwa-bar--install')?.remove();
    }
}

async function install(config) {
    if (deferredPrompt) {
        const prompt = deferredPrompt;
        deferredPrompt = null;
        syncInstallButtons();
        // İstem açılamazsa (örn. kullanıcı etkileşimi yok) yakalanmamış reddedilmiş söz kalmaz.
        await prompt.prompt().catch(() => {});

        return;
    }

    // Safari dışı tarayıcıda yönerge anlamsızdır (iOS adımları Chrome'da uygulanamaz): yalnız Safari'de açılır.
    if (isIos || isMacSafari) {
        showGuide(config);
    }
}

/** Tek seferlik kurulum kartı; kapatılınca belirli gün boyunca yeniden çıkmaz. */
function offerInstallCard(config) {
    if (document.querySelector('.pwa-bar--install') || isDismissed() || !canInstall()) {
        return;
    }

    const open = element('button', { type: 'button', class: 'pwa-bar__action' }, icon('arrow-down-tray'), config.messages.install);
    const dismiss = element('button', { type: 'button', class: 'pwa-bar__close', 'aria-label': config.messages.dismiss }, icon('x-mark'));
    const card = element('div', { class: 'pwa-bar pwa-bar--install', role: 'region', 'aria-label': config.messages.install }, open, dismiss);

    open.addEventListener('click', () => install(config));
    dismiss.addEventListener('click', () => {
        rememberDismissal();
        card.remove();
    });

    document.body.append(card);
}

/** iOS/macOS Safari için adım adım yönerge penceresi (<dialog>). */
function showGuide(config) {
    const mac = isMacSafari;
    const steps = mac ? config.messages.install_mac_steps : config.messages.install_ios_steps;
    const title = mac ? config.messages.install_mac_title : config.messages.install_ios_title;
    const close = element('button', { type: 'button', class: 'pwa-bar__action' }, config.messages.dismiss);
    const dialog = element('dialog', { class: 'pwa-guide', 'aria-labelledby': 'pwa-guide-title' },
        icon('arrow-up-on-square'),
        element('h2', { id: 'pwa-guide-title' }, title),
        element('ol', {}, ...steps.map((step) => element('li', {}, step))),
        close);

    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => dialog.remove());
    document.body.append(dialog);
    dialog.showModal();
}

function isDismissed() {
    try {
        return Date.now() - Number(localStorage.getItem(DISMISS_KEY) ?? 0) < DISMISS_DAYS * DAY_MS;
    } catch {
        return false;
    }
}

function rememberDismissal() {
    try {
        localStorage.setItem(DISMISS_KEY, String(Date.now()));
    } catch {
        // Depolama kapalıysa kart bir sonraki sayfada yeniden çıkabilir; zararsızdır.
    }
}
