/**
 * Çevrimdışı durum çubuğu: yalnızca bağlantı yokken görünür (kalıcı değildir).
 * Çevrimdışıyken yazma/senkron yoktur; çubuk kullanıcıyı bilgilendirir.
 */

import { element, icon } from './dom';

export function watchConnection(config) {
    const bar = element('div', { class: 'pwa-bar pwa-bar--offline', role: 'status', 'aria-live': 'polite', hidden: true },
        icon('signal-slash'),
        element('span', {}, config.messages.offline));

    document.body.append(bar);

    const sync = () => {
        bar.hidden = navigator.onLine;
    };

    // `wire:navigate` gezintisi gövdeyi değiştirir ve çubuğu söker: her gezintide yeniden eklenir.
    document.addEventListener('livewire:navigated', () => {
        if (!bar.isConnected) document.body.append(bar);
        sync();
    });

    window.addEventListener('online', sync);
    window.addEventListener('offline', sync);
    sync();
}
