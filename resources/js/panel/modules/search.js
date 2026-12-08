/**
 * Komut paleti (Ctrl/Cmd+K): açma/kapama, klavye gezintisi ve odak yönetimi.
 *
 * Sonuçları sunucu üretir (Livewire bileşeni `search.command-palette`); burada yalnız arayüz davranışı vardır:
 *  - Ctrl/Cmd+K ve "/" paleti açar (kısayol kaydındaki "arama" eylemi de bu olayı kullanır);
 *  - Yukarı/Aşağı seçimi taşır, Enter açar, Ctrl/Cmd+Enter yeni sekmede açar, Tab bölümler arası atlar, Esc kapatır;
 *  - sonuç listesi her yenilendiğinde (MutationObserver) seçim ilk öğeye döner (`aria-activedescendant` ile ekran okuyucuya bildirilir).
 */
import '../../../css/filament/admin/dashboard-palette.css';

const OPEN_EVENT = 'open-command-palette';
const ITEM_SELECTOR = '[data-palette-item]';
const EDITABLE_SELECTOR = 'input, textarea, select, [contenteditable=""], [contenteditable="true"], [role="textbox"]';

/** Paletin yerleştirildiği sayfada (oturum açılmış panel) bir palet bileşeni var mı? */
const paletteExists = () => document.querySelector('[x-data="commandPalette"]') !== null;

/** Odak form alanındaysa tek tuşlu kısayollar çalışmaz; birleşimler (Ctrl/Cmd+K) her yerde çalışır. */
const isEditable = (element) => element instanceof Element && element.closest(EDITABLE_SELECTOR) !== null;

/** Açık bir başka modal (Filament) var mı? Palet kendi penceresini hariç tutar. */
const otherDialogOpen = () =>
    Array.from(document.querySelectorAll('[aria-modal="true"]')).some((dialog) => dialog.getClientRects().length > 0 && !dialog.classList.contains('cmdk'));

/**
 * Pencere düzeyinde, YAKALAMA aşamasında dinler: paletin kısayolu, panelin diğer kısayol işleyicisinden
 * ("mod+k" = arama alanına odak) önce çalışır ve olayı tüketir.
 */
window.addEventListener(
    'keydown',
    (event) => {
        if (typeof event.key !== 'string' || event.isComposing || !paletteExists()) {
            return;
        }

        const isModK = (event.ctrlKey || event.metaKey) && !event.altKey && event.key.toLowerCase() === 'k';
        const isSlash = event.key === '/' && !event.ctrlKey && !event.metaKey && !event.altKey && !isEditable(event.target) && !otherDialogOpen();

        if (isModK || isSlash) {
            event.preventDefault();
            event.stopImmediatePropagation();
            window.dispatchEvent(new CustomEvent(OPEN_EVENT));
        }
    },
    true,
);

/** Alpine bileşenini kaydeder. */
function register() {
    window.Alpine.data('commandPalette', () => ({
        open: false,
        activated: false,
        activeId: null,

        observer: null,

        init() {
            // Sonuç listesi Livewire yanıtıyla yenilenince seçim ilk öğeye döner.
            this.observer = new MutationObserver(() => this.reset());
            this.observer.observe(this.$root.querySelector('[role="listbox"]'), { childList: true, subtree: true });
        },

        destroy() {
            this.observer?.disconnect();
        },

        show() {
            this.open = true;

            // Bölümler palet ilk açıldığında hesaplanır (kapalıyken sunucuya yük bindirilmez).
            if (!this.activated) {
                this.activated = true;
                this.$wire.activate();
            }

            this.$nextTick(() => {
                this.$refs.input?.focus();
                this.$refs.input?.select();
                this.reset();
            });
        },

        hide() {
            this.open = false;
            this.activeId = null;
        },

        items() {
            return Array.from(this.$root.querySelectorAll(ITEM_SELECTOR));
        },

        /** Seçimi ilk öğeye alır (öğe yoksa temizler). */
        reset() {
            this.select(0);
        },

        /** Verilen sıradaki öğeyi seçili yapar ve görünür alana kaydırır. */
        select(index) {
            const items = this.items();
            items.forEach((item) => item.setAttribute('aria-selected', 'false'));

            if (items.length === 0) {
                this.activeId = null;

                return;
            }

            const next = items[((index % items.length) + items.length) % items.length];
            next.setAttribute('aria-selected', 'true');
            next.scrollIntoView({ block: 'nearest' });
            this.activeId = next.id;
        },

        current() {
            return this.items().findIndex((item) => item.id === this.activeId);
        },

        /** Tab: bir sonraki bölümün ilk öğesine atlar. */
        jumpGroup(direction) {
            const items = this.items();
            const index = this.current();

            if (index < 0) {
                return;
            }

            const group = items[index].closest('[role="group"]');
            const groups = Array.from(this.$root.querySelectorAll('[role="group"]')).filter((candidate) => candidate.querySelector(ITEM_SELECTOR));
            const target = groups[(groups.indexOf(group) + direction + groups.length) % groups.length];

            this.select(items.indexOf(target.querySelector(ITEM_SELECTOR)));
        },

        onKeydown(event) {
            switch (event.key) {
                case 'Escape':
                    event.preventDefault();
                    this.hide();
                    break;
                case 'ArrowDown':
                    event.preventDefault();
                    this.select(this.current() + 1);
                    break;
                case 'ArrowUp':
                    event.preventDefault();
                    this.select(this.current() - 1);
                    break;
                case 'Tab':
                    event.preventDefault();
                    this.jumpGroup(event.shiftKey ? -1 : 1);
                    break;
                case 'Enter': {
                    const item = this.items()[this.current()];

                    if (!item) {
                        break;
                    }

                    event.preventDefault();

                    if (event.ctrlKey || event.metaKey) {
                        // Ctrl/Cmd+Enter: yeni sekmede aç; kayıt seçimi "Son Kayıtlar"a yine yazılır.
                        if (item.dataset.type) {
                            this.$wire.remember(item.dataset.type, item.dataset.id);
                        }

                        window.open(item.dataset.url ?? item.getAttribute('href'), '_blank', 'noopener');
                    } else {
                        item.click();
                    }

                    break;
                }
            }
        },
    }));
}

// Alpine henüz başlamadıysa `alpine:init` olayını bekler; başlamışsa hemen kaydeder.
if (window.Alpine) {
    register();
} else {
    document.addEventListener('alpine:init', register);
}
