// Erişilebilirlik: yatay kaydırılabilen tablo kapları klavyeyle odaklanıp kaydırılabilsin (WCAG 2.1.1).
// Filament tablo kabına odak noktası vermez; kaydırma çubuğu çıktığında `tabindex="0"` verilir,
// çubuk kaybolunca geri alınır. Livewire ile gelen yeni tablolar için DOM değişimi izlenir.

const SELECTOR = '.fi-ta-content-ctn';

/** Kabın içeriği taşıyorsa klavyeyle odaklanabilir yapar; taşmıyorsa odak noktasını kaldırır. */
function syncScrollable(container) {
    const scrollable = container.scrollWidth > container.clientWidth || container.scrollHeight > container.clientHeight;

    if (scrollable) {
        container.setAttribute('tabindex', '0');
    } else {
        container.removeAttribute('tabindex');
    }
}

function syncAll() {
    document.querySelectorAll(SELECTOR).forEach(syncScrollable);
}

let scheduled = false;

/** Art arda gelen değişimleri tek bir çerçevede toplar. */
function schedule() {
    if (scheduled) {
        return;
    }

    scheduled = true;
    requestAnimationFrame(() => {
        scheduled = false;
        syncAll();
    });
}

new MutationObserver(schedule).observe(document.documentElement, { childList: true, subtree: true });
window.addEventListener('resize', schedule);
document.addEventListener('DOMContentLoaded', syncAll);
