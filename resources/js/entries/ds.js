/**
 * Genel site tasarım sistemi: tek JS girişi. Tüm içerik JS'siz de tam gelir; bu betik yalnız iyileştirmedir.
 * Alpine CSP derlemesi kullanılır (satır içi ifade yok); bileşenler `resources/js/ds/*` içinde Alpine.data ile kaydedilir.
 */
import '../ds/deprecated-globals.js';
import Alpine from '@alpinejs/csp';

import registerPrimitives from '../ds/primitives.js';
import registerData from '../ds/data.js';
import registerNavigation from '../ds/navigation.js';
import registerOverlays from '../ds/overlays.js';
import registerSectionsB from '../ds/sections-b.js';
import registerContent from '../ds/content.js';
import registerAuth from '../ds/auth.js';
import startLinkWarmup from '../ds/link-warmup.js';

const registrations = [registerPrimitives, registerData, registerNavigation, registerOverlays, registerSectionsB, registerContent, registerAuth];

/** Tüm grup kayıtlarını verilen Alpine örneğine uygular. */
const registerAll = (instance) => registrations.forEach((register) => register(instance));

if (window.Alpine) {
    // Sayfada başka bir paket (örn. Livewire) Alpine'i zaten getirdi ve kendisi başlatacak: yalnız bileşenleri kaydet.
    document.addEventListener('alpine:init', () => registerAll(window.Alpine));
} else {
    window.Alpine = Alpine;
    registerAll(Alpine);
    Alpine.start();
}

// Speculation Rules desteklemeyen tarayıcılarda sonraki sayfayı önceden yükler (Alpine'den bağımsız).
startLinkWarmup();
