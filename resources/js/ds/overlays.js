/**
 * Katman bileşenleri için Alpine kayıtları: dialog/sheet, popover, dropdown menu, select menu,
 * tooltip/hover card, toast ve komut paleti.
 *
 * İlke: içerik ve temel etkileşim JS'siz çalışır (yerel <dialog>, Popover API, <details>, <select>);
 * buradaki kod yalnız iyileştirmedir. Alpine CSP derlemesi: satır içi ifade yok; bileşenler Alpine.data ile adlandırılır
 * ve DOM durumu `init()` içindeki kapanışta (closure) tutulur. Metinler Blade'den `data-*` nitelikleriyle gelir.
 *
 * @param {import('alpinejs').Alpine} Alpine
 */

import { FOCUSABLE, isVisible, visibleFocusables } from './focusable.js';
import releaseFocus from './release-focus.js';

/* ------------------------------------------------------------------------------------------------------------
   Ortak yardımcılar
   ------------------------------------------------------------------------------------------------------------ */

/** Boşluk (px): yüzen paneller ile tetikleyici arasındaki mesafe ve görünüm alanı kenar payı. */
const GAP = 4;
const VIEWPORT_MARGIN = 8;
/** Çok kısa görünümde yüzen panelin inebileceği en küçük yükseklik (px): birkaç satır kaydırılabilir kalır. */
const MIN_PANEL_HEIGHT = 96;
/** Yönün karşıtı: görünüm alanına sığmayan panel ve ipucu bu yöne çevrilir. */
const OPPOSITE_PLACEMENT = { top: 'bottom', bottom: 'top', left: 'right', right: 'left' };

/** Tarayıcı CSS çapa konumlandırmayı (anchor-scope + position-anchor) destekliyor mu? Desteklemiyorsa konumu JS hesaplar. */
const anchorReady = typeof CSS !== 'undefined' && CSS.supports('anchor-scope', '--a') && CSS.supports('position-anchor', '--a');

/** Klavyeyle odaklanabilir (ve etkin) menü/liste öğelerini döndürür. */
const enabledItems = (container, selector) =>
    [...container.querySelectorAll(selector)].filter((item) => !item.hidden && !item.disabled && item.getAttribute('aria-disabled') !== 'true');

/** Sayfa diline göre küçük harf: eşleştirmeler Türkçe "I/İ" gibi dile özgü kurallara uyar. */
const lowerCase = (value) => value.toLocaleLowerCase(document.documentElement.lang || undefined);

/** Yazarak arama (typeahead) için birikimli tampon: 500 ms hareketsizlikten sonra sıfırlanır. */
const createTypeahead = () => {
    let buffer = '';
    let timer = 0;

    return (character) => {
        buffer += lowerCase(character);
        window.clearTimeout(timer);
        timer = window.setTimeout(() => { buffer = ''; }, 500);

        return buffer;
    };
};

/** Tek karakterli, değiştirici tuşsuz bir tuş basışı mı (yazarak arama için)? */
const isPrintable = (event) => event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey && event.key !== ' ';

/** Dokunma/odak değişimlerinden sonra odağı güvenle verir (gizli/silinmiş öğede hata atmaz). */
const focusSafely = (element) => element?.focus?.({ preventScroll: true });

/** Yazım (IME) birleştirmesi sürüyor mu? Birleştirmeyi onaylayan Enter/Esc tuşları eyleme dönüşmez. */
const isComposing = (event) => event.isComposing || event.keyCode === 229;

/** Sunucu ya da çağıran kaynaklı adres: yalnız site içi (`/`, `#`) ve http(s) adresi geçer; aksi halde `null`. */
const safeHref = (value) => (typeof value === 'string' && /^(https?:\/\/|\/(?!\/)|#)/i.test(value.trim()) ? value.trim() : null);

/**
 * Açık modal pencerelerin açılış sırası: DOM sırası üst katmanı söylemez (iç içe pencerede sonra açılan üsttedir).
 * `open` niteliği değiştikçe sıra sayısı güncellenir; `topModal()` en son açılanı verir.
 */
const modalOrder = new WeakMap();
let modalCounter = 0;
let modalTrackerInstalled = false;

const installModalTracker = () => {
    if (modalTrackerInstalled) return;
    modalTrackerInstalled = true;

    new MutationObserver((records) => records.forEach(({ target }) => {
        if (target instanceof HTMLDialogElement && target.open) modalOrder.set(target, ++modalCounter);
    })).observe(document, { attributes: true, attributeFilter: ['open'], subtree: true });
};

const topModal = () => [...document.querySelectorAll('dialog:modal')].reduce(
    (top, dialog) => (!top || (modalOrder.get(dialog) ?? 0) >= (modalOrder.get(top) ?? 0) ? dialog : top),
    null,
);

/**
 * Yüzen panelin (popover="auto") tetikleyiciyle bağını kurar: aria-expanded eşitleme, genişlik değişkeni ve
 * çapa konumlandırma desteklenmeyen tarayıcılarda JS ile konumlama. Dönen işlev dinleyicileri kaldırır.
 */
function bindFloating(trigger, panel, onToggle = () => {}) {
    const place = () => {
        const [side, align = 'center'] = (panel.dataset.placement || 'bottom-start').split('-');
        const anchor = trigger.getBoundingClientRect();
        const { innerWidth, innerHeight } = window;
        let box;

        // Panel seçilen yanda boş kalan alana sığar (kendi içinde kayar); yan yetmiyor ve karşı yan genişse oraya çevrilir.
        const room = { top: anchor.top - GAP - VIEWPORT_MARGIN, bottom: innerHeight - anchor.bottom - GAP - VIEWPORT_MARGIN };
        const vertical = side === 'top' || side === 'bottom';

        panel.style.removeProperty('--ui-available-height');

        let edge = side;

        if (vertical && panel.getBoundingClientRect().height > room[side] && room[OPPOSITE_PLACEMENT[side]] > room[side]) {
            edge = OPPOSITE_PLACEMENT[side];
        }

        const available = vertical ? room[edge] : innerHeight - 2 * VIEWPORT_MARGIN;

        panel.style.setProperty('--ui-available-height', `${Math.max(MIN_PANEL_HEIGHT, Math.round(available))}px`);
        box = panel.getBoundingClientRect();

        let top = anchor.bottom + GAP;
        let left = anchor.left;

        if (edge === 'top') {
            top = anchor.top - box.height - GAP;
        } else if (side === 'left' || side === 'right') {
            // Yatay yerleşimde de sığmayan yan karşıya çevrilir.
            const roomLeft = anchor.left - GAP - VIEWPORT_MARGIN;
            const roomRight = innerWidth - anchor.right - GAP - VIEWPORT_MARGIN;
            const toLeft = side === 'left' ? box.width <= roomLeft || roomLeft >= roomRight : box.width > roomRight && roomLeft > roomRight;

            top = anchor.top;
            left = toLeft ? anchor.left - box.width - GAP : anchor.right + GAP;
        }

        if (vertical) {
            left = align === 'end' ? anchor.right - box.width : align === 'center' ? anchor.left + (anchor.width - box.width) / 2 : anchor.left;
        }

        left = Math.max(VIEWPORT_MARGIN, Math.min(left, innerWidth - box.width - VIEWPORT_MARGIN));
        top = Math.max(VIEWPORT_MARGIN, Math.min(top, innerHeight - box.height - VIEWPORT_MARGIN));

        panel.style.setProperty('--ui-left', `${Math.round(left)}px`);
        panel.style.setProperty('--ui-top', `${Math.round(top)}px`);
    };

    const handleToggle = (event) => {
        const open = event.newState === 'open';

        trigger.setAttribute('aria-expanded', String(open));

        if (open) {
            panel.style.setProperty('--ui-anchor-width', `${trigger.getBoundingClientRect().width}px`);
            if (!anchorReady) place();
        }

        onToggle(open, event);
    };

    panel.addEventListener('toggle', handleToggle);

    // SSR `aria-expanded` yazmaz; durum burada gerçeğe göre kurulur ve her açılış/kapanışta eşitlenir.
    trigger.setAttribute('aria-expanded', String(panel.matches(':popover-open')));

    // Çapa desteği yoksa kaydırma/yeniden boyutlandırmada açık paneli yeniden konumla.
    // Çapa desteği varsa konumu CSS yönetir; dinleyiciler yalnız JS konumlamasında gerekir (boş kaydırma çağrısı yok).
    const reposition = () => { if (panel.matches(':popover-open')) place(); };

    if (!anchorReady) {
        window.addEventListener('resize', reposition);
        window.addEventListener('scroll', reposition, { passive: true, capture: true });
    }

    return () => {
        panel.removeEventListener('toggle', handleToggle);

        if (!anchorReady) {
            window.removeEventListener('resize', reposition);
            window.removeEventListener('scroll', reposition, { capture: true });
        }
    };
}

/** Sayfadaki etkin toaster (ikincisi olay dinlemez). */
let activeToaster = null;

/**
 * Tooltip grup gecikmesi: bir ipucu açılınca belge kökü `data-hint-warm` taşır ve ipucundan çıkıldıktan sonra kısa süre daha taşımaya
 * devam eder; bu sürede başka bir ipucuna girilirse açılış gecikmesi CSS'te atlanır. İşaret girişten ÖNCE bulunmalıdır: giriş anında
 * konursa stil, gecikmeli geçişi çoktan başlatmış olur (geçişin gecikmesi sonradan değişmez).
 */
const TOOLTIP_GROUP_MS = 500;
let warmReleaseTimer = 0;

const setHintWarm = (warm) => document.documentElement.toggleAttribute('data-hint-warm', warm);

/** Sarmalayıcının açılış gecikmesi (ms): `--ui-hint-delay` CSS değeri (`350ms`). */
const hintDelay = (root) => {
    const value = getComputedStyle(root).getPropertyValue('--ui-hint-delay').trim();

    return Number.parseFloat(value) * (value.endsWith('ms') ? 1 : 1000) || 0;
};

/** Tek bir 'sanitize' adımı: sunucudan gelen vurgulu HTML'den yalnız metin ve <mark> düğümlerini hedefe ekler. */
function appendHighlighted(parent, html) {
    const template = document.createElement('template');

    template.innerHTML = html;
    template.content.childNodes.forEach((node) => {
        if (node.nodeName === 'MARK') {
            const mark = document.createElement('mark');

            mark.textContent = node.textContent;
            parent.append(mark);
        } else {
            parent.append(document.createTextNode(node.textContent));
        }
    });
}

/** Küçük DOM üretici: <tag class=... attr=...> + çocuklar. */
function element(tag, attributes = {}, ...children) {
    const node = document.createElement(tag);

    Object.entries(attributes).forEach(([name, value]) => {
        if (value === null || value === undefined || value === false) return;
        node.setAttribute(name, value === true ? '' : String(value));
    });
    node.append(...children.filter((child) => child !== null && child !== undefined));

    return node;
}

/**
 * Klavyeyle kaydırılabilirlik (WCAG 2.1.1): taşan ve içinde odaklanabilir öğe bulunmayan kaydırma kabı (gövde ya da, kısa
 * görünümde, panelin kendisi) odaklanabilir ve adlı bir bölge olur; taşma bitince nitelikler geri alınır.
 */
function keepScrollable(dialog) {
    const panel = dialog.querySelector(':scope > .ui-dialog-panel');

    if (!panel || typeof ResizeObserver === 'undefined') return () => {};

    const containers = [panel, ...panel.querySelectorAll(':scope > .ui-dialog-body')];

    const unmark = (node) => {
        if (!node.hasAttribute('data-ui-scroll')) return;
        ['data-ui-scroll', 'tabindex', 'role', 'aria-labelledby', 'aria-label'].forEach((name) => node.removeAttribute(name));
    };

    const mark = (node) => {
        const title = dialog.getAttribute('aria-labelledby');

        node.setAttribute('data-ui-scroll', '');
        node.setAttribute('tabindex', '0');
        node.setAttribute('role', 'region');
        // Ad, pencere başlığını yinelemez ("Başlık içeriği"); etiket yoksa başlığa/pencere adına düşülür.
        if (dialog.dataset.scrollLabel) node.setAttribute('aria-label', dialog.dataset.scrollLabel);
        else node.setAttribute(title ? 'aria-labelledby' : 'aria-label', title || dialog.getAttribute('aria-label') || '');
    };

    const sync = () => containers.forEach((node) => {
        const scrolls = node.scrollHeight > node.clientHeight + 1 && ['auto', 'scroll'].includes(getComputedStyle(node).overflowY);

        if (scrolls && visibleFocusables(node).length === 0) mark(node);
        else unmark(node);
    });

    const resize = new ResizeObserver(sync);
    const content = new MutationObserver(sync);

    containers.forEach((node) => resize.observe(node));
    content.observe(panel, { childList: true, subtree: true, characterData: true });

    return () => {
        resize.disconnect();
        content.disconnect();
    };
}

/* ------------------------------------------------------------------------------------------------------------
   Invoker Commands çoklu dolgusu (commandfor/command): destekleyen tarayıcıda hiçbir şey yapmaz.
   ------------------------------------------------------------------------------------------------------------ */

let invokerPolyfillInstalled = false;

function installInvokerPolyfill() {
    const supported = typeof HTMLButtonElement !== 'undefined' && 'command' in HTMLButtonElement.prototype;

    if (supported || invokerPolyfillInstalled) return;
    invokerPolyfillInstalled = true;

    document.addEventListener('click', (event) => {
        const invoker = event.target.closest?.('button[commandfor]');

        if (!invoker || invoker.disabled) return;

        const target = document.getElementById(invoker.getAttribute('commandfor'));
        const command = invoker.getAttribute('command');

        if (!(target instanceof HTMLDialogElement)) return;

        if (command === 'show-modal' && !target.open) target.showModal();
        if (command === 'close' && target.open) target.close();
    });
}

/* ------------------------------------------------------------------------------------------------------------
   Geri/ileri önbelleği (bfcache): sayfaya önbellekten dönüldüğünde açık kalmış katmanlar kapatılır.
   Palet kendi `pagehide` kapanışını yönetir; dialog/sheet ve popover/menü/select için tek ortak dinleyici yeter.
   ------------------------------------------------------------------------------------------------------------ */

let bfcacheGuardInstalled = false;

function installBfcacheGuard() {
    if (bfcacheGuardInstalled) return;
    bfcacheGuardInstalled = true;

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;

        document.querySelectorAll('dialog.ui-dialog[open]').forEach((dialog) => dialog.close());
        document.querySelectorAll('[popover="auto"]:popover-open').forEach((panel) => panel.hidePopover());
    });
}

/* ------------------------------------------------------------------------------------------------------------
   Select menu / combobox
   ------------------------------------------------------------------------------------------------------------ */

/** Kök gözlemcisi: eklenen düğümlerin ve `data-enhanced` işaretinin korunduğunu izler. */
const GUARD_OPTIONS = { childList: true, subtree: true, attributes: true, attributeFilter: ['data-enhanced'] };

/** Kaynak <select> üzerinde tetikleyiciye yansıyan nitelikler. */
const MIRRORED_ATTRIBUTES = ['aria-describedby', 'aria-invalid', 'aria-required', 'aria-label', 'required', 'disabled', 'tabindex', 'aria-hidden'];

/**
 * Tek bir select menu kurar. Dönen nesne: `intact()` eklenen düğümler hâlâ yerinde mi, `dispose()` her şeyi geri alır.
 *
 * @param {HTMLElement} root `.ui-select-menu` kökü
 * @returns {{ intact: () => boolean, dispose: () => void } | null}
 */
function mountSelect(root) {
    const native = root.querySelector('select');
    const host = root.querySelector('.ui-select');

    if (!native || !host) return null;

    // Yeniden kurulumda önceki turdan kalan düğümler temizlenir.
    host.querySelectorAll(':scope > .ui-select-trigger, :scope > .ui-select-panel').forEach((node) => node.remove());

    const cleanups = [];
    const on = (target, type, handler) => {
        if (!target) return;
        target.addEventListener(type, handler);
        cleanups.push(() => target.removeEventListener(type, handler));
    };

    const searchable = root.dataset.searchable === 'true';
    const uid = native.id || (root.dataset.uid ||= `select-${Math.random().toString(36).slice(2, 8)}`);
    const panelId = `${uid}-panel`;
    const listId = `${uid}-list`;
    const typeahead = createTypeahead();
    const checkTemplate = root.querySelector('template[data-ui-select-check]');
    const errorTemplate = root.querySelector('template[data-ui-select-error]');

    // --- Düğme (combobox): adı yalnız etikettir, seçili değer içeriğidir ---
    const valueLabel = element('span', { class: 'ui-select-value', id: `${uid}-value` });
    const trigger = element(
        'button',
        {
            type: 'button',
            id: `${uid}-trigger`,
            class: 'ui-select-trigger chrome hit-area',
            role: 'combobox',
            'aria-haspopup': 'listbox',
            'aria-expanded': 'false',
            'aria-controls': listId,
            popovertarget: panelId,
            'data-size': root.dataset.size || 'md',
        },
        valueLabel,
    );
    const label = native.id ? document.querySelector(`label[for="${CSS.escape(native.id)}"]`) : null;

    if (label) label.id ||= `${uid}-label`;

    // --- Panel: isteğe bağlı arama alanı + liste + boş durum ---
    const search = searchable
        ? element('input', {
            type: 'search',
            class: 'ui-select-search',
            role: 'combobox',
            autocomplete: 'off',
            autocapitalize: 'off',
            spellcheck: 'false',
            placeholder: root.dataset.searchPlaceholder,
            'aria-label': root.dataset.searchPlaceholder,
            'aria-autocomplete': 'list',
            'aria-expanded': 'false',
            'aria-controls': listId,
        })
        : null;
    const listbox = element('div', { id: listId, class: 'ui-select-list', role: 'listbox', tabindex: searchable ? null : '0' });
    const empty = element('p', { class: 'ui-select-empty', hidden: true, role: 'status' }, root.dataset.emptyLabel);
    const panel = element(
        'div',
        { id: panelId, popover: 'auto', class: 'ui-floating ui-select-panel', 'data-placement': 'bottom-start' },
        ...[search, listbox, empty],
    );

    // --- Seçenekleri <option> öğelerinden kur ---
    let entries = [];
    let activeIndex = -1;

    const addOption = (option, parent) => {
        const node = element(
            'div',
            {
                id: `${uid}-opt-${entries.length}`,
                class: 'ui-select-option',
                role: 'option',
                'aria-selected': 'false',
                'aria-disabled': option.disabled ? 'true' : null,
                'data-value': option.value,
            },
            element('span', { class: 'ui-select-option-label' }, option.textContent),
        );

        if (checkTemplate) node.append(checkTemplate.content.cloneNode(true));
        parent.append(node);
        entries.push({ node, option, text: lowerCase(option.textContent.trim()), placeholder: option.value === '' });
    };

    const build = () => {
        entries = [];
        activeIndex = -1;
        listbox.replaceChildren();

        [...native.children].forEach((child, groupIndex) => {
            if (child.tagName === 'OPTGROUP') {
                const headingId = `${uid}-group-${groupIndex}`;
                const group = element(
                    'div',
                    { class: 'ui-select-group', role: 'group', 'aria-labelledby': headingId },
                    element('div', { class: 'ui-select-group-label', id: headingId, role: 'presentation' }, child.label),
                );

                [...child.children].forEach((option) => addOption(option, group));
                listbox.append(group);
            } else if (child.tagName === 'OPTION') {
                addOption(child, listbox);
            }
        });

        // Boş değerli yer tutucu seçenek listede gösterilmez (seçilebilir bir değer değildir).
        entries.filter((entry) => entry.placeholder).forEach((entry) => { entry.node.hidden = true; });
    };

    // --- Durum ---
    const focusTarget = () => search ?? listbox;
    const visible = () => entries.filter((entry) => !entry.node.hidden && entry.option.disabled === false);
    const selectedEntry = () => entries.find((entry) => entry.option.selected && !entry.placeholder);

    const setActive = (entry, scroll = true) => {
        entries.forEach((item) => item.node.removeAttribute('data-active'));
        activeIndex = entry ? entries.indexOf(entry) : -1;

        if (!entry) {
            focusTarget().removeAttribute('aria-activedescendant');

            return;
        }

        entry.node.setAttribute('data-active', '');
        focusTarget().setAttribute('aria-activedescendant', entry.node.id);
        if (scroll) entry.node.scrollIntoView({ block: 'nearest' });
    };

    const sync = () => {
        const selected = selectedEntry();

        valueLabel.textContent = selected ? selected.option.textContent.trim() : root.dataset.placeholder;
        trigger.toggleAttribute('data-placeholder', !selected);
        entries.forEach((entry) => {
            const isSelected = entry === selected;

            entry.node.setAttribute('aria-selected', String(isSelected));
            entry.node.toggleAttribute('data-selected', isSelected);
        });
    };

    // --- İstemci hata satırı (yerel doğrulama balonunun yerine alan hatası) ---
    let formInvalid = false;
    let clientError = null;

    const fieldError = () => root.closest('.ui-field')?.querySelector(':scope > .ui-field-error:not([data-ui-select-client])') ?? null;

    const showClientError = () => {
        if (!errorTemplate || fieldError()) return;

        clientError ??= errorTemplate.content.firstElementChild.cloneNode(true);
        clientError.id = `${uid}-client-error`;
        clientError.querySelector('[data-ui-select-message]').textContent = native.validationMessage;
        if (!clientError.isConnected) root.after(clientError);
    };

    const clearClientError = () => {
        clientError?.remove();
        clientError = null;
    };

    /** Kaynağın ad, açıklama, zorunluluk, geçersizlik ve devre dışılık durumunu tetikleyiciye yansıtır. */
    const reflect = () => {
        const toggle = (name, value) => {
            if (value) trigger.setAttribute(name, value);
            else trigger.removeAttribute(name);
        };

        if (label) trigger.setAttribute('aria-labelledby', label.id);
        else toggle('aria-label', native.getAttribute('aria-label'));

        // Liste kutusu da tetikleyici gibi adlıdır (axe: aria-input-field-name).
        if (label) listbox.setAttribute('aria-labelledby', label.id);
        else listbox.setAttribute('aria-label', native.getAttribute('aria-label') || root.dataset.placeholder || '');

        const describedBy = [native.getAttribute('aria-describedby'), clientError?.id].filter(Boolean).join(' ');

        toggle('aria-describedby', describedBy);
        toggle('aria-required', native.required || native.getAttribute('aria-required') === 'true' ? 'true' : null);
        toggle('aria-invalid', formInvalid || native.getAttribute('aria-invalid') === 'true' ? 'true' : null);
        trigger.disabled = native.disabled;

        if (native.getAttribute('tabindex') !== '-1') native.setAttribute('tabindex', '-1');
        if (native.getAttribute('aria-hidden') !== 'true') native.setAttribute('aria-hidden', 'true');
    };

    /** Kullanıcı ya da betik geçerli bir değer verince sunucu ve doğrulama hatası durumu düşer. */
    const revalidate = () => {
        if (native.validity.valid) {
            formInvalid = false;
            native.removeAttribute('aria-invalid');
            clearClientError();
        } else if (formInvalid) {
            showClientError();
        }

        reflect();
    };

    const filter = (query) => {
        const needle = lowerCase(query.trim());

        entries.forEach((entry) => {
            entry.node.hidden = entry.placeholder || (needle !== '' && !entry.text.includes(needle));
        });
        // Tüm seçenekleri gizlenen grup başlığı da gizlenir.
        listbox.querySelectorAll('.ui-select-group').forEach((group) => {
            group.hidden = [...group.querySelectorAll('.ui-select-option')].every((node) => node.hidden);
        });
        empty.hidden = visible().length > 0;
        setActive(visible()[0] ?? null);
    };

    const choose = (entry) => {
        if (!entry || entry.option.disabled) return;

        native.value = entry.option.value;
        native.dispatchEvent(new Event('input', { bubbles: true }));
        native.dispatchEvent(new Event('change', { bubbles: true }));
        sync();
        panel.hidePopover();
        focusSafely(trigger);
    };

    const step = (delta) => {
        const list = visible();

        if (list.length === 0) return;
        const current = list.indexOf(entries[activeIndex]);

        setActive(list[(current + delta + list.length) % list.length]);
    };

    // --- Açılış ---
    let prepared = false;

    /**
     * Açılışta bir kez: liste süzülür, seçili (yoksa ilk) seçenek etkinleşir ve odak panele geçer. Arama metni kapanışta
     * silinir: `toggle` gelmeden yazılmış metin korunur.
     */
    const prepare = () => {
        if (prepared) return;
        prepared = true;
        search?.setAttribute('aria-expanded', 'true');

        const query = search?.value ?? '';

        filter(query);

        if (query === '') setActive(selectedEntry() ?? visible()[0] ?? null);

        focusSafely(focusTarget());
    };

    /** Klavyeyle açılış: `toggle` olayı eşzamansız geldiğinden panel hemen hazırlanır; hızlı yazım tuş kaybetmez. */
    const openNow = () => {
        if (panel.matches(':popover-open')) return;
        panel.showPopover();
        prepare();
    };

    host.append(trigger, panel);
    cleanups.push(bindFloating(trigger, panel, (open) => {
        if (open) {
            prepare();

            return;
        }

        prepared = false;

        if (search) {
            search.value = '';
            search.setAttribute('aria-expanded', 'false');
        }

        setActive(null);
    }));

    // Kapalıyken: ok tuşları açar; Home/End açıp uca gider; yazdırılabilir tuş açıp eşleşir (APG).
    on(trigger, 'keydown', (event) => {
        if (panel.matches(':popover-open') || isComposing(event)) return;

        if (['ArrowDown', 'ArrowUp'].includes(event.key)) {
            event.preventDefault();
            openNow();
        } else if (event.key === 'Home' || event.key === 'End') {
            event.preventDefault();
            openNow();
            const list = visible();

            setActive(list[event.key === 'Home' ? 0 : list.length - 1] ?? null);
        } else if (isPrintable(event)) {
            event.preventDefault();
            openNow();

            if (search) {
                search.value = event.key;
                filter(event.key);

                return;
            }

            const typed = typeahead(event.key);
            const match = visible().find((entry) => entry.text.startsWith(typed));

            if (match) setActive(match);
        }
    });

    on(panel, 'keydown', (event) => {
        if (isComposing(event)) return;

        const list = visible();

        switch (event.key) {
            case 'ArrowDown':
                event.preventDefault();
                step(1);
                break;
            case 'ArrowUp':
                event.preventDefault();
                step(-1);
                break;
            case 'Home':
                if (!search) { event.preventDefault(); setActive(list[0] ?? null); }
                break;
            case 'End':
                if (!search) { event.preventDefault(); setActive(list[list.length - 1] ?? null); }
                break;
            case 'Enter':
                event.preventDefault();
                choose(entries[activeIndex]);
                break;
            case ' ':
                if (!search) { event.preventDefault(); choose(entries[activeIndex]); }
                break;
            case 'Escape':
                // type="search" girdisi ilk Esc'te yalnız metni siler; panel tek Esc ile kapanır (komut paletiyle aynı davranış).
                if (search) {
                    event.preventDefault();
                    panel.hidePopover();
                    focusSafely(trigger);
                }
                break;
            case 'Tab':
                panel.hidePopover();
                break;
            default:
                if (!search && isPrintable(event)) {
                    const typed = typeahead(event.key);
                    const match = list.find((entry) => entry.text.startsWith(typed));

                    if (match) setActive(match);
                }
        }
    });

    on(search, 'input', () => filter(search.value));
    on(panel, 'pointerover', (event) => {
        const node = event.target.closest('.ui-select-option');
        const entry = entries.find((item) => item.node === node);

        if (entry && !entry.option.disabled) setActive(entry, false);
    });
    on(panel, 'click', (event) => {
        const node = event.target.closest('.ui-select-option');

        choose(entries.find((item) => item.node === node));
    });

    // Kaynak <select> dışarıdan değişirse (kullanıcı seçimi, form sıfırlama, betik) görünüm eşitlenir.
    on(native, 'change', () => { sync(); revalidate(); });
    on(native.form, 'reset', () => window.setTimeout(() => { formInvalid = false; clearClientError(); sync(); reflect(); }, 0));
    // <label> tıklaması kaynak select'e odak yollar: odağı düğmeye aktar.
    on(native, 'focus', () => focusSafely(trigger));
    // Yerel doğrulama balonu görünmez kaynağa bağlanırdı: bastırılır, ileti alan hatası olarak yazılır.
    on(native, 'invalid', (event) => {
        event.preventDefault();
        formInvalid = true;
        showClientError();
        reflect();

        // Formdaki ilk geçersiz denetim buysa odak tetikleyiciye verilir (tarayıcının odaklamasından sonra).
        if (!native.form || native.form.querySelector('input:invalid, select:invalid, textarea:invalid') === native) {
            window.setTimeout(() => trigger.focus(), 0);
        }
    });

    const source = new MutationObserver((records) => {
        if (records.some((record) => record.type !== 'attributes' || record.target !== native)) {
            build();
            sync();
        }

        reflect();
    });

    build();
    sync();
    reflect();
    source.observe(native, {
        attributes: true,
        attributeFilter: [...MIRRORED_ATTRIBUTES, 'label', 'value', 'selected'],
        childList: true,
        characterData: true,
        subtree: true,
    });
    root.setAttribute('data-enhanced', '');

    return {
        intact: () => native.isConnected && trigger.isConnected && panel.isConnected && root.hasAttribute('data-enhanced'),
        dispose: () => {
            source.disconnect();
            clearClientError();
            cleanups.forEach((cleanup) => cleanup());
            trigger.remove();
            panel.remove();
        },
    };
}

/* ------------------------------------------------------------------------------------------------------------
   Kayıtlar
   ------------------------------------------------------------------------------------------------------------ */

export default function register(Alpine) {
    installInvokerPolyfill();
    installBfcacheGuard();
    installModalTracker();

    /**
     * Dialog / sheet / alert dialog: yerel <dialog>. Odak tuzağı, Esc ve geri odak tarayıcıdan gelir.
     * Eklenen: dış alana (arka plana) tıklayınca kapatma ve `data-open-on-load` ile kendiliğinden açılma.
     */
    Alpine.data('uiDialog', () => ({
        init() {
            const dialog = this.$el;
            let pressedOnBackdrop = false;
            let opener = null;

            // Tıklama yalnız basma VE bırakma arka planda olduysa kapatır (metin seçerken kazara kapanmaz).
            dialog.addEventListener('pointerdown', (event) => { pressedOnBackdrop = event.target === dialog; });
            dialog.addEventListener('click', (event) => {
                if (pressedOnBackdrop && event.target === dialog && dialog.dataset.dismissible !== 'false') dialog.close();
                pressedOnBackdrop = false;
            });

            // `escapable="false"`: Esc (iptal) isteği yutulur; kaydedilmemiş form gibi durumlarda pencere yalnız bir eylemle kapanır.
            if (dialog.dataset.escapable === 'false') dialog.addEventListener('cancel', (event) => event.preventDefault());

            // İlk odak: kapatma düğmesi değil, gövdedeki ilk giriş alanı (varsa; açıkça `autofocus` verilmişse ona dokunulmaz).
            if (!dialog.querySelector('[autofocus]')) {
                dialog.querySelector(
                    '.ui-dialog-body :is(input:not([type="hidden"]), select, textarea):not([disabled], [readonly], [aria-hidden="true"])',
                )?.setAttribute('autofocus', '');
            }

            // Kapanışta odak tetikleyiciye döner; WebKit fare tıklamasında düğmeye odak vermediğinden tarayıcı odağı gövdeye bırakır.
            const trackOpener = (event) => {
                opener = event.target.closest?.(`[commandfor="${CSS.escape(dialog.id)}"]`) ?? opener;
            };
            const restoreOpener = () => {
                const active = document.activeElement;
                // Odak "kayıp": gövdede ya da yalnız programatik odaklanan bir kapta (örn. `main[tabindex="-1"]`) kaldıysa.
                const lost = active === null || active === document.body || active.matches('[tabindex="-1"]');

                if (lost && opener?.isConnected) focusSafely(opener);
                opener = null;
            };

            document.addEventListener('click', trackOpener, true);
            dialog.addEventListener('close', restoreOpener);

            if (dialog.hasAttribute('data-open-on-load') && !dialog.open) dialog.showModal();

            const releaseScroll = keepScrollable(dialog);

            this.release = () => {
                releaseScroll();
                document.removeEventListener('click', trackOpener, true);
            };
        },
        destroy() {
            this.release?.();
        },
    }));

    /**
     * Popover: açık/kapalı durumunu tetikleyiciyle eşitler; çapa desteği yoksa konumlar. `role="dialog"` panel açılınca odak
     * ilk denetime (yoksa panele) gider; odak tetikleyiciden ve panelden çıkınca panel kapanır. Esc ve odağın tetikleyiciye
     * dönüşü yerel Popover API'sindendir.
     */
    Alpine.data('uiPopover', () => ({
        init() {
            const root = this.$el;
            const trigger = root.querySelector('.ui-popover-trigger');
            const panel = root.querySelector('.ui-floating');
            const isDialog = panel.getAttribute('role') === 'dialog';

            this.release = bindFloating(trigger, panel, (open) => {
                if (!open || !isDialog) return;

                const first = visibleFocusables(panel)[0];

                if (!first) panel.setAttribute('tabindex', '-1');
                focusSafely(first ?? panel);
            });

            if (!isDialog) return;

            root.addEventListener('focusout', (event) => {
                // `relatedTarget` boşsa odak bir yere taşınmadı (boş alana tıklama): dış tıklamayı Popover API yönetir.
                if (event.relatedTarget instanceof Node && !root.contains(event.relatedTarget) && panel.matches(':popover-open')) {
                    panel.hidePopover();
                }
            });
        },
        destroy() {
            this.release?.();
        },
    }));

    /**
     * Dropdown menu (APG "menu button"): açılınca ilk öğeye odak, ok tuşları/Home/End/harfle arama,
     * Tab ile kapanma, öğe seçilince kapanma. JS yoksa öğeler normal sekme sırasında kalır.
     */
    Alpine.data('uiMenu', () => ({
        init() {
            const root = this.$el;
            const trigger = root.querySelector('.ui-dropdown-trigger');
            const panel = root.querySelector('.ui-menu');
            const itemSelector = '[role^="menuitem"]';
            const typeahead = createTypeahead();

            const items = () => enabledItems(panel, itemSelector);
            const move = (target) => {
                if (target) focusSafely(target);
            };

            // Yuvarlanan odak: öğeler yalnız programatik odak alır (roving tabindex).
            const prepare = () => panel.querySelectorAll(itemSelector).forEach((item) => item.setAttribute('tabindex', '-1'));

            // `toggle` olayı eşzamansız gelir: klavyeyle açılışta hedef öğe burada saklanır, açılış tamamlanınca odaklanır.
            let openAt = 'first';
            let openedByPointer = false;

            // Fareyle/dokunmayla açılışta odak öğeye değil panele gider (öğe halkası yalnız klavye içindir); ok tuşları öğelere geçer.
            trigger.addEventListener('pointerdown', () => { openedByPointer = true; });
            trigger.addEventListener('keydown', () => { openedByPointer = false; });

            this.release = bindFloating(trigger, panel, (open) => {
                if (!open) return;
                prepare();

                if (openedByPointer) {
                    openedByPointer = false;
                    panel.setAttribute('tabindex', '-1');
                    focusSafely(panel);

                    return;
                }

                const list = items();

                move(openAt === 'last' ? list[list.length - 1] : list[0]);
                openAt = 'first';
            });

            // Klavyeyle açma: Aşağı ok ilk, Yukarı ok son öğeye odaklar.
            trigger.addEventListener('keydown', (event) => {
                if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
                event.preventDefault();

                const last = event.key === 'ArrowUp';

                if (panel.matches(':popover-open')) {
                    const list = items();

                    move(last ? list[list.length - 1] : list[0]);

                    return;
                }

                openAt = last ? 'last' : 'first';
                panel.showPopover();
            });

            panel.addEventListener('keydown', (event) => {
                const list = items();
                const index = list.indexOf(document.activeElement);

                switch (event.key) {
                    case 'ArrowDown':
                        event.preventDefault();
                        move(list[(index + 1) % list.length]);
                        break;
                    case 'ArrowUp':
                        event.preventDefault();
                        move(list[index < 0 ? list.length - 1 : (index - 1 + list.length) % list.length]);
                        break;
                    case ' ':
                        // Bağlantı öğesi Space ile etkinleşmez (yalnız <button> etkinleşir); APG menü öğesinde ikisi de çalışır.
                        if (event.target.matches?.('a[role^="menuitem"]')) {
                            event.preventDefault();
                            event.target.click();
                        }
                        break;
                    case 'Home':
                        event.preventDefault();
                        move(list[0]);
                        break;
                    case 'End':
                        event.preventDefault();
                        move(list[list.length - 1]);
                        break;
                    case 'Tab':
                        // Menüden Tab ile çıkış: paneli kapat, odağı tetikleyiciye ver (doğal sıra oradan sürer).
                        panel.hidePopover();
                        break;
                    default:
                        if (isPrintable(event)) {
                            const typed = typeahead(event.key);
                            const match = list.find((item) => lowerCase(item.textContent.trim()).startsWith(typed));

                            if (match) move(match);
                        }
                }
            });

            // Fare: üzerine gelinen öğe odak alır (klavye ve fare aynı vurguyu paylaşır); seçim paneli kapatır.
            panel.addEventListener('pointerover', (event) => {
                const item = event.target.closest(itemSelector);

                if (item && !item.hasAttribute('disabled') && item.getAttribute('aria-disabled') !== 'true') move(item);
            });
            panel.addEventListener('click', (event) => {
                const item = event.target.closest(itemSelector);

                if (item && !item.hasAttribute('disabled') && item.getAttribute('aria-disabled') !== 'true') panel.hidePopover();
            });
        },
        destroy() {
            this.release?.();
        },
    }));

    /**
     * Select menu / combobox: gerçek <select> kaynak olarak kalır (form değeri, doğrulama, sıfırlama);
     * JS erişilebilir bir combobox + listbox kurar. Liste <option>/<optgroup> öğelerinden üretilir ve kaynak değiştikçe
     * (Livewire yeniden çizimi, betik) görünüm yeniden eşitlenir.
     */
    Alpine.data('uiSelect', () => ({
        init() {
            const root = this.$el;
            let mounted = mountSelect(root);

            if (!mounted) return;

            // Yeniden çizim (morph) eklenen düğmeyi/listeyi silebilir ya da kaynağı değiştirebilir: bileşen baştan kurulur.
            const guard = new MutationObserver(() => {
                if (mounted?.intact()) return;

                // `mounted` kaynak kaybolunca null kalabilir: kaynak geri eklendiğinde bileşen yeniden kurulur.
                guard.disconnect();
                mounted?.dispose();
                mounted = mountSelect(root);
                guard.observe(root, GUARD_OPTIONS);
            });

            guard.observe(root, GUARD_OPTIONS);
            this.release = () => {
                guard.disconnect();
                mounted?.dispose();
            };
        },
        destroy() {
            this.release?.();
        },
    }));

    /**
     * Tooltip ve hover card: görünürlük CSS'tedir; JS erişilebilirlik (aria-describedby, Esc ile kapatma, odaklanabilir
     * tetikleyici) ve görünüm alanı çarpışması ekler: çapraz eksende içeri itilir (clamp); çapa konumlandırma yoksa içerik
     * kenardan taşınca karşı yöne de çevrilir (flip; destek varsa çevirmeyi CSS yapar). Konum kapalıyken de uygulanır;
     * böylece gizli içerik sayfada yatay kaydırma üretmez. Bitişik ipuçları arasında gezerken ikincisi gecikmesiz açılır.
     */
    Alpine.data('uiHint', () => ({
        init() {
            const root = this.$el;
            const content = root.querySelector('[data-ui-hint-content]');
            const declared = root.dataset.placement;
            const focusable = [...root.querySelectorAll(FOCUSABLE)].find((node) => !content.contains(node));

            // Tetikleyici odaklanabilir değilse kapsayıcı klavye ile ulaşılabilir olur.
            const trigger = focusable ?? root;

            if (!focusable) root.setAttribute('tabindex', '0');

            if (content.getAttribute('role') === 'tooltip') {
                content.id ||= `hint-${Math.random().toString(36).slice(2, 8)}`;
                if (!trigger.hasAttribute('aria-describedby')) trigger.setAttribute('aria-describedby', content.id);
            }

            // Esc: görünen ipucunu kapatır (WCAG 1.4.13) ve tuşu tüketir; böylece pencere içindeki ilk Esc pencereyi kapatmaz.
            // İşaretçi/odak ayrılınca ipucu yeniden etkinleşir.
            const dismiss = (event) => {
                if (event.key !== 'Escape' || getComputedStyle(content).visibility !== 'visible') return;

                event.preventDefault();
                event.stopPropagation();
                root.setAttribute('data-dismissed', '');
            };
            const isTooltip = root.classList.contains('ui-tooltip');
            let pointerInside = false;
            let focusInside = false;

            // Esc ile kapatılan ipucu, imleç ya da odaktan biri hâlâ içerideyken geri gelmez.
            const restore = () => { if (!pointerInside && !focusInside) root.removeAttribute('data-dismissed'); };

            /** İçerik görünüm alanı dışına taşıyor mu? (yönler: kenar payıyla birlikte) */
            const overflowing = (rect, vertical) => vertical
                ? rect.top < VIEWPORT_MARGIN || rect.bottom > window.innerHeight - VIEWPORT_MARGIN
                : rect.left < VIEWPORT_MARGIN || rect.right > document.documentElement.clientWidth - VIEWPORT_MARGIN;

            /** Bildirilen yönden başlar; taşıyorsa karşı yöne çevirir (karşı yön de taşıyorsa bildirilen yön korunur), çapraz eksende içeri iter. */
            const place = () => {
                content.style.removeProperty('--ui-hint-shift');

                const vertical = declared === 'top' || declared === 'bottom';

                // Çapa konumlandırma varsa yön çevirmeyi tarayıcı yapar (position-try); yedek yolda burada çevrilir.
                if (!anchorReady) {
                    root.dataset.placement = declared;

                    if (overflowing(content.getBoundingClientRect(), vertical)) {
                        root.dataset.placement = OPPOSITE_PLACEMENT[declared];

                        if (overflowing(content.getBoundingClientRect(), vertical)) root.dataset.placement = declared;
                    }
                }

                if (!vertical) return;

                const rect = content.getBoundingClientRect();
                const right = document.documentElement.clientWidth - VIEWPORT_MARGIN;
                const shift = rect.left < VIEWPORT_MARGIN ? VIEWPORT_MARGIN - rect.left : Math.min(0, right - rect.right);

                if (shift !== 0) content.style.setProperty('--ui-hint-shift', `${Math.round(shift)}px`);
            };
            let frame = 0;
            const schedulePlace = () => {
                window.cancelAnimationFrame(frame);
                frame = window.requestAnimationFrame(place);
            };

            // Esc dinleyicisi yalnız ipucu etkileşimdeyken (üzerine gelme/odak) belgeye bağlıdır.
            let engaged = 0;
            const engage = () => {
                if (engaged === 0) document.addEventListener('keydown', dismiss, true);
                engaged += 1;
            };
            const disengage = () => {
                engaged = Math.max(0, engaged - 1);
                if (engaged === 0) document.removeEventListener('keydown', dismiss, true);
            };
            let openTimer = 0;
            const onEnter = () => {
                pointerInside = true;
                if (isTooltip) {
                    window.clearTimeout(warmReleaseTimer);
                    openTimer = window.setTimeout(() => setHintWarm(true), hintDelay(root));
                }
                engage();
                place();
            };
            const onFocus = () => { focusInside = true; engage(); place(); };
            const onLeave = () => {
                if (isTooltip) {
                    window.clearTimeout(openTimer);
                    window.clearTimeout(warmReleaseTimer);
                    warmReleaseTimer = window.setTimeout(() => setHintWarm(false), TOOLTIP_GROUP_MS);
                }
                disengage();
                restore();
            };

            root.addEventListener('pointerenter', onEnter);
            root.addEventListener('focusin', onFocus);
            root.addEventListener('pointerleave', () => { pointerInside = false; onLeave(); });
            root.addEventListener('focusout', (event) => { focusInside = event.relatedTarget instanceof Node && root.contains(event.relatedTarget); onLeave(); });
            window.addEventListener('resize', schedulePlace);
            root.setAttribute('data-ready', '');
            schedulePlace();
            this.release = () => {
                window.clearTimeout(openTimer);
                window.cancelAnimationFrame(frame);
                document.removeEventListener('keydown', dismiss, true);
                window.removeEventListener('resize', schedulePlace);

                // İşaretçi içerideyken yıkım olduysa `pointerleave` gelmez: belge kökündeki "ısınmış" işareti yine de süre sonunda kalkar.
                if (isTooltip && pointerInside) {
                    window.clearTimeout(warmReleaseTimer);
                    warmReleaseTimer = window.setTimeout(() => setHintWarm(false), TOOLTIP_GROUP_MS);
                }
            };
        },
        destroy() {
            this.release?.();
        },
    }));

    /**
     * Toaster: `ui:toast` olayıyla toast ekler. Duyuru, sunucunun bastığı iki kalıcı boş canlı bölgeden (kibar ve ivedi)
     * yapılır: metin bir tik sonra yazılır, görsel kart ayrıdır. Bilgi/başarı toast'ı süre dolunca kapanır (süreler CSS
     * token'larından okunur); uyarı, hata ve eylemli toast kullanıcı kapatana kadar durur. F8 odağı bölgeye götürür ve geri
     * getirir. Bölge üst katmana alınır; modal pencere açıkken (belgenin kalanı etkisiz olduğundan) toast'lar ve canlı
     * bölgeler en üstteki pencerenin içindeki bölgede durur, pencere kapanınca alttaki pencereye ya da ana bölgeye döner.
     * Süre metin uzunluğuna göre uzar ve sekme gizliyken akmaz; aynı toast tekrarlanmaz; kalıcı (uyarı/hata) toast'lar yalnız
     * üst sınır aşılınca eskiden başlayarak düşer.
     */
    Alpine.data('uiToaster', () => ({
        init() {
            const root = this.$el;
            const template = root.querySelector('template[data-ui-toast-template]');
            const MAX_VISIBLE = 4;
            const MAX_STICKY = 6;
            /** Okuma süresi: en az CSS süresi; uzun metinde 4 sn + karakter başına 60 ms (WCAG 2.2.1). */
            const READ_BASE_MS = 4000;
            const READ_PER_CHAR_MS = 60;
            /** Modal bölgesinde yeni canlı bölgeye yazmadan önce ekran okuyucunun bölgeyi tanıması için bekleme (ms). */
            const FRESH_REGION_DELAY_MS = 150;
            const STICKY_VARIANTS = ['warning', 'destructive'];
            let returnFocus = null;

            // Sayfada tek toaster etkindir: ikincisi olay dinlemez, aynı toast iki kez gösterilmez.
            if (activeToaster?.isConnected && activeToaster !== root) return;
            activeToaster = root;

            root.setAttribute('data-enhanced', '');

            /** CSS zaman değerini (`8s`, `160ms`) milisaniyeye çevirir. */
            const duration = (name) => {
                const value = getComputedStyle(root).getPropertyValue(name).trim();

                return Number.parseFloat(value) * (value.endsWith('ms') ? 1 : 1000) || 0;
            };

            const isSticky = (toast) => STICKY_VARIANTS.includes(toast.dataset.variant) || toast.querySelector('[data-ui-toast-action]:not([hidden])') !== null;
            const alive = (region) => [...region.querySelectorAll('.ui-toast:not([data-state="closed"])')];

            const raise = () => {
                if (!root.showPopover) return;
                if (!root.hasAttribute('popover')) root.setAttribute('popover', 'manual');
                // Yeniden göstermek bölgeyi üst katman yığınının en üstüne taşır.
                if (root.matches(':popover-open')) root.hidePopover();
                root.showPopover();
            };

            /** Toast metnini (ön ek, başlık, açıklama) ilgili canlı bölgeye bir tik sonra yazar. */
            const announce = (region, toast) => {
                const assertive = STICKY_VARIANTS.includes(toast.dataset.variant);
                const live = region.querySelector(`:scope > [data-ui-toast-live="${assertive ? 'assertive' : 'polite'}"]`);
                const parts = [
                    toast.querySelector(`[data-prefix="${toast.dataset.variant}"]`),
                    toast.querySelector('[data-ui-toast-title]'),
                    toast.querySelector('[data-ui-toast-description]'),
                ];
                const message = parts.map((node) => node?.textContent.trim()).filter(Boolean).join(' ');

                if (!live || !message) return;

                const delay = region.hasAttribute('data-fresh') ? FRESH_REGION_DELAY_MS : 0;

                region.removeAttribute('data-fresh');
                window.requestAnimationFrame(() => window.setTimeout(() => {
                    live.append(element('p', {}, message));
                    while (live.childElementCount > MAX_VISIBLE) live.firstElementChild.remove();
                }, delay));
            };

            const remove = (toast) => {
                if (toast.dataset.state === 'closed') return;

                const hadFocus = toast.contains(document.activeElement);

                releaseFocus(toast);
                toast.dataset.state = 'closed';
                window.clearTimeout(toast.uiTimer);
                window.setTimeout(() => toast.remove(), duration('--duration-base'));

                // Odaklı son toast kapandıysa odak F8 öncesindeki yere döner.
                if (hadFocus && returnFocus?.isConnected && alive(toast.parentElement).length === 0) focusSafely(returnFocus);
            };

            const dismiss = (event) => {
                const control = event.target.closest('[data-ui-toast-close], [data-ui-toast-action]');

                if (control) remove(control.closest('.ui-toast'));
            };

            /** Toast'ın ekleneceği bölge: açık modal varsa en üsttekinin içindeki bölge (tıklanabilir/odaklanabilir kalır), yoksa ana bölge. */
            const hostRegion = () => {
                const modal = topModal();

                if (!modal) return root;

                let region = modal.querySelector(':scope > .ui-toaster');

                if (!region) {
                    region = element('div', {
                        class: 'ui-toaster', role: 'region', tabindex: '-1', 'aria-label': root.getAttribute('aria-label'),
                        'aria-keyshortcuts': 'F8', 'data-enhanced': true, 'data-fresh': true,
                    });
                    region.append(...[...root.querySelectorAll(':scope > [data-ui-toast-live]')].map((live) => live.cloneNode(false)));
                    region.addEventListener('click', dismiss);
                    modal.append(region);
                }

                return region;
            };

            /** Modal kapanınca içindeki bölgenin yaşayan toast'ları ana bölgeye taşınır (kayıt sonrası kapanan pencerede toast kaybolmaz). */
            const restoreFromModal = (event) => {
                if (!(event.target instanceof HTMLDialogElement)) return;

                const region = event.target.querySelector(':scope > .ui-toaster');

                if (!region) return;

                // Alttaki modal pencere (varsa) ya da ana bölge devralır.
                const heir = hostRegion();

                heir.append(...alive(region));
                region.remove();
                if (heir === root) raise();
            };

            // Süre sayacı: fare ya da odak toast'ın üzerindeyken duraklar, ikisi de ayrılınca kalan süreyle sürer.
            const arm = (toast) => {
                if (isSticky(toast)) return;

                // Sunucuda basılan toast'ta açıklama yoksa öğe de yoktur; bu yüzden isteğe bağlı erişim.
                const textLength = ['[data-ui-toast-title]', '[data-ui-toast-description]'].reduce((total, selector) => total + (toast.querySelector(selector)?.textContent.length ?? 0), 0);
                let remaining = Number(toast.dataset.duration ?? Math.max(duration('--ui-toast-lifetime'), READ_BASE_MS + READ_PER_CHAR_MS * textLength));

                if (!remaining) return;

                let startedAt = null;
                let pointerInside = false;
                let focusInside = false;

                const start = () => {
                    if (startedAt !== null || pointerInside || focusInside || document.hidden) return;
                    startedAt = Date.now();
                    toast.uiTimer = window.setTimeout(() => remove(toast), remaining);
                };
                const pause = () => {
                    if (startedAt === null) return;
                    window.clearTimeout(toast.uiTimer);
                    remaining -= Date.now() - startedAt;
                    startedAt = null;
                };

                // Sekme gizliyken süre akmaz (kullanıcı toast'ı görmeden kaybolmasın); görünür olunca kalan süreyle sürer.
                toast.uiPause = pause;
                toast.uiResume = start;
                toast.addEventListener('pointerenter', () => { pointerInside = true; pause(); });
                toast.addEventListener('pointerleave', () => { pointerInside = false; start(); });
                toast.addEventListener('focusin', () => { focusInside = true; pause(); });
                toast.addEventListener('focusout', (event) => {
                    focusInside = toast.contains(event.relatedTarget);
                    start();
                });
                start();
            };

            const show = (detail = {}) => {
                const source = template?.content.firstElementChild;

                if (!source) return;

                const toast = source.cloneNode(true);
                const variant = ['info', 'success', 'warning', 'destructive'].includes(detail.variant) ? detail.variant : 'default';
                const action = toast.querySelector('[data-ui-toast-action]');

                toast.dataset.variant = variant;
                if (detail.duration !== undefined) toast.dataset.duration = String(detail.duration);
                toast.querySelector('[data-ui-toast-title]').textContent = detail.title ?? '';
                toast.querySelector('[data-ui-toast-description]').textContent = detail.description ?? '';

                // Eylem yalnız site içi ya da http(s) adresine gider.
                const actionHref = safeHref(detail.action?.href);

                if (action && detail.action?.label && actionHref) {
                    action.textContent = detail.action.label;
                    action.setAttribute('href', actionHref);
                    action.hidden = false;
                } else {
                    action?.remove();
                }

                const region = hostRegion();

                // Aynı değişken, başlık ve açıklamayla açık bir toast varsa yenisi eklenmez (art arda tetiklenen hata yığılmaz).
                const signature = (node) => [node.dataset.variant, node.querySelector('[data-ui-toast-title]')?.textContent, node.querySelector('[data-ui-toast-description]')?.textContent].join('\u0000');

                if (alive(region).some((item) => signature(item) === signature(toast))) return;

                region.append(toast);

                // Fazla toast'lar en eskiden başlayarak kaldırılır: önce kapanması beklenen (geçici) olanlar; kalıcı (uyarı/hata)
                // toast yalnız kalıcıların kendi üst sınırı aşılınca düşer, kullanıcı kapatmadan sessizce kaybolmaz.
                const evictable = () => alive(region).filter((item) => item !== toast);

                while (alive(region).length > MAX_VISIBLE && evictable().some((item) => !isSticky(item))) {
                    remove(evictable().find((item) => !isSticky(item)));
                }

                while (alive(region).filter(isSticky).length > MAX_STICKY) remove(evictable().find(isSticky));

                arm(toast);
                if (region === root) raise();
                announce(region, toast);
            };

            /** F8: odak toast bölgesine gider; bölgedeyken önceki yerine döner. */
            const onKeydown = (event) => {
                if (event.key !== 'F8' || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;

                const region = topModal()?.querySelector(':scope > .ui-toaster') ?? root;

                if (region.contains(document.activeElement)) {
                    event.preventDefault();
                    focusSafely(returnFocus?.isConnected ? returnFocus : document.body);
                } else if (alive(region).length > 0) {
                    event.preventDefault();
                    returnFocus = document.activeElement;
                    region.focus();
                }
            };

            root.addEventListener('click', dismiss);

            const onVisibility = () => document.querySelectorAll('.ui-toast').forEach((toast) => (document.hidden ? toast.uiPause?.() : toast.uiResume?.()));
            const onToast = (event) => show(event.detail ?? {});

            // Yakalama aşaması: kabarmayan `document.dispatchEvent(new CustomEvent('ui:toast', …))` çağrısı da, kabaran olaylar da
            // ve doğrudan window'a gönderilenler (Livewire.dispatch) de tek dinleyiciyle, tek kez yakalanır.
            window.addEventListener('ui:toast', onToast, true);
            // `close` olayı kabarmaz; yakalama aşamasında dinlenir.
            document.addEventListener('close', restoreFromModal, true);
            document.addEventListener('keydown', onKeydown);
            document.addEventListener('visibilitychange', onVisibility);
            this.release = () => {
                window.removeEventListener('ui:toast', onToast, true);
                document.removeEventListener('close', restoreFromModal, true);
                document.removeEventListener('keydown', onKeydown);
                document.removeEventListener('visibilitychange', onVisibility);
                root.querySelectorAll('.ui-toast').forEach((toast) => window.clearTimeout(toast.uiTimer));
                if (activeToaster === root) activeToaster = null;
            };

            // Sunucunun bastığı toast'lar da aynı yaşam döngüsüne girer ve duyurulur.
            alive(root).forEach((toast) => { arm(toast); announce(root, toast); });
            raise();
        },
        destroy() {
            this.release?.();
        },
    }));

    /**
     * Komut paleti (Ctrl/Cmd+K): yalnız arayüz. Sonuçlar sunucudaki öneri uç noktasından gelir
     * (ara + iptal edilebilir istek); boş sorguda Blade'in bastığı statik öğeler gösterilir.
     */
    Alpine.data('uiCommand', () => ({
        init() {
            const root = this.$el;
            const dialog = root.querySelector('dialog');
            const form = root.querySelector('form');
            const input = form.querySelector('input[name]');
            const list = root.querySelector('[role="listbox"]');
            const status = root.querySelector('[data-ui-command-status]');
            const staticNodes = [...list.childNodes];
            const suggestUrl = root.dataset.suggestUrl;
            const minChars = Number(root.dataset.minChars) || 2;
            const DEBOUNCE_MS = 160;

            let controller = null;
            let timer = 0;
            let requestId = 0;
            let activeIndex = -1;

            // Süzmeyle gizlenen satırlar (kendisi ya da grubu `hidden`) gezinmeye girmez.
            const options = () => [...list.querySelectorAll('[role="option"]')].filter((node) => !node.closest('[hidden]'));

            /** Vurgu fareyle verildiyse true: fare listeden çıkınca vurgu kalkar, klavye vurgusu korunur. */
            let pointerActive = false;

            const setActive = (index) => {
                const all = options();

                pointerActive = false;
                all.forEach((node) => {
                    node.removeAttribute('data-active');
                    node.setAttribute('aria-selected', 'false');
                });
                activeIndex = index >= 0 && index < all.length ? index : -1;

                if (activeIndex < 0) {
                    input.removeAttribute('aria-activedescendant');

                    return;
                }

                const node = all[activeIndex];

                node.id ||= `${list.id}-opt-${activeIndex}`;
                node.setAttribute('data-active', '');
                node.setAttribute('aria-selected', 'true');
                input.setAttribute('aria-activedescendant', node.id);
                node.scrollIntoView({ block: 'nearest' });
            };

            const announce = (message) => { status.textContent = message ?? ''; };
            const sync = () => input.setAttribute('aria-expanded', String(options().length > 0));

            /** Boş sorgu: statik öğeleri geri koy. */
            const showStatic = () => {
                staticNodes.forEach((node) => {
                    if (node.nodeType !== Node.ELEMENT_NODE) return;

                    node.hidden = false;
                    node.querySelectorAll('[hidden]').forEach((hidden) => { hidden.hidden = false; });
                });
                list.replaceChildren(...staticNodes);
                announce('');
                setActive(-1);
                sync();
            };

            /**
             * Öneri uç noktası yoksa (statik palet) yazılan metin, Blade'in bastığı satırları başlık ve adrese göre istemcide süzer;
             * eşleşen yoksa boş durum duyurulur.
             */
            const filterStatic = (query) => {
                const needle = lowerCase(query);

                list.querySelectorAll('[role="option"]').forEach((node) => {
                    node.hidden = needle !== '' && !lowerCase(`${node.textContent} ${node.getAttribute('href') ?? ''}`).includes(needle);
                });
                list.querySelectorAll('[role="group"]').forEach((group) => {
                    group.hidden = [...group.querySelectorAll('[role="option"]')].every((node) => node.hidden);
                });
                announce(needle !== '' && options().length === 0 ? root.dataset.emptyLabel : '');
                setActive(options().length > 0 && needle !== '' ? 0 : -1);
                sync();
            };

            /** Sunucu yanıtını (güvenli: yalnız metin + <mark>) listeye çevir. */
            const render = (data, query) => {
                const fragment = document.createDocumentFragment();

                // Yalnız aynı kökenli adresler bağlantı olur (dizin içeriği panelden düzenlenebilir; `javascript:` vb. girmez).
                const hits = (data.hits ?? []).filter((hit) => {
                    try {
                        return new URL(hit.url, window.location.href).origin === window.location.origin;
                    } catch {
                        return false;
                    }
                });

                hits.forEach((hit) => {
                    const title = element('span', { class: 'ui-command-item-title' });
                    const excerpt = element('span', { class: 'ui-command-item-excerpt' });

                    appendHighlighted(title, hit.title_html ?? hit.title ?? '');
                    appendHighlighted(excerpt, hit.excerpt_html ?? '');

                    fragment.append(element(
                        'a',
                        { role: 'option', class: 'ui-command-item', href: safeHref(hit.url) ?? '#', tabindex: '-1', 'aria-selected': 'false' },
                        element('span', { class: 'ui-command-item-main' }, title, excerpt.textContent ? excerpt : null),
                        hit.type_label ? element('span', { class: 'ui-command-item-type' }, hit.type_label) : null,
                    ));
                });

                if (hits.length > 0) {
                    const target = new URL(form.action, window.location.href);

                    target.searchParams.set(input.name, query);
                    fragment.append(element('a', { role: 'option', class: 'ui-command-item ui-command-all', href: target.toString(), tabindex: '-1', 'aria-selected': 'false' }, root.dataset.allLabel));
                }

                list.replaceChildren(fragment);
                announce(hits.length > 0 ? data.status : root.dataset.emptyLabel);
                setActive(options().length > 0 ? 0 : -1);
                sync();
            };

            const search = async (query) => {
                controller?.abort();
                controller = new AbortController();
                requestId += 1;

                const current = requestId;
                const url = new URL(suggestUrl, window.location.href);

                url.searchParams.set(input.name, query);
                announce(root.dataset.loadingLabel);

                try {
                    const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: controller.signal });

                    if (!response.ok) throw new Error(String(response.status));
                    const data = await response.json();

                    if (current === requestId) render(data, query);
                } catch (error) {
                    if (error.name === 'AbortError') return;
                    list.replaceChildren();
                    announce(root.dataset.errorLabel);
                    sync();
                }
            };

            input.addEventListener('input', () => {
                window.clearTimeout(timer);

                // Yeni yazımla önceki sonuçların seçimi bayatlar: Enter bayat sonuca gitmez, tam aramayı gönderir.
                setActive(-1);

                const query = input.value.trim();

                if (!suggestUrl) {
                    filterStatic(query);

                    return;
                }

                if (query.length < minChars) {
                    controller?.abort();
                    requestId += 1;
                    showStatic();

                    return;
                }

                timer = window.setTimeout(() => search(query), DEBOUNCE_MS);
            });

            input.addEventListener('keydown', (event) => {
                if (isComposing(event)) return;

                const count = options().length;

                if (event.key === 'ArrowDown' && count > 0) {
                    event.preventDefault();
                    setActive((activeIndex + 1) % count);
                } else if (event.key === 'ArrowUp' && count > 0) {
                    event.preventDefault();
                    setActive(activeIndex < 0 ? count - 1 : (activeIndex - 1 + count) % count);
                } else if (event.key === 'Escape') {
                    // type="search" girdisi ilk Esc'te yalnız metni siler; palet tek Esc ile kapanır.
                    event.preventDefault();
                    dialog.close();
                } else if (event.key === 'Enter' && activeIndex >= 0) {
                    // Seçili sonuç varsa oraya git; yoksa form normal GET aramasını (tam arama sayfası) yapar.
                    event.preventDefault();

                    const option = options()[activeIndex];

                    // Ctrl/Cmd+Enter sonucu yeni sekmede açar (tarayıcı bağlantı alışkanlığı).
                    if ((event.ctrlKey || event.metaKey) && option.href) {
                        window.open(option.href, '_blank', 'noopener');
                    } else {
                        option.click();
                    }
                }
            });

            // Fare listeden çıkınca son üzerine gelinen öğe vurgulu kalıp Enter'ın hedefi olmasın.
            list.addEventListener('pointerleave', () => {
                if (pointerActive) {
                    pointerActive = false;
                    setActive(-1);
                }
            });

            list.addEventListener('pointermove', (event) => {
                const index = options().indexOf(event.target.closest('[role="option"]'));

                if (index >= 0 && index !== activeIndex) {
                    setActive(index);
                    pointerActive = true;
                }
            });

            // Kapanışta bekleyen istek iptal edilir, girdi ve liste ilk hâline döner.
            const reset = () => {
                controller?.abort();
                window.clearTimeout(timer);
                input.value = '';
                showStatic();
            };
            // Sayfadan ayrılırken (pagehide) palet kapatılır: geri/ileri önbelleğine (bfcache) açık palet ve eski sonuçlar girmez.
            const onPageHide = () => {
                if (dialog.open) dialog.close();
                reset();
            };

            dialog.addEventListener('close', () => { reset(); restoreOpener(); });
            window.addEventListener('pagehide', onPageHide);

            // Mac'te değiştirici tuş adı: Ctrl yerine Cmd simgesi.
            const platform = navigator.userAgentData?.platform ?? navigator.platform ?? '';
            const isApple = /mac|iphone|ipad|ipod/i.test(platform);

            if (isApple) root.querySelectorAll('[data-ui-command-mod]').forEach((node) => { node.textContent = '⌘'; });

            let opener = null;

            const open = (trigger = null) => {
                if (dialog.open) return;
                opener = trigger ?? document.activeElement;
                dialog.showModal();
                input.focus();
                input.select();
            };

            // Açan öğe artık görünmüyorsa (kapanan mobil menü içindeki bağlantı) odak menü düğmesine döner; yoksa tarayıcının
            // kendi geri odağı yeterlidir.
            const restoreOpener = () => {
                if (opener && opener !== document.body && !isVisible(opener)) {
                    opener.closest('details')?.querySelector(':scope > summary')?.focus();
                }

                opener = null;
            };

            const onKeydown = (event) => {
                // IME birleştirme sırasında ve başka bir modal açıkken (kurulum rehberi vb.) kısayol sessiz kalır.
                if (event.repeat || event.isComposing) return;
                if (!dialog.open && document.querySelector('dialog:modal')) return;

                if ((event.ctrlKey || event.metaKey) && !event.altKey && !event.shiftKey && event.key.toLowerCase() === 'k') {
                    event.preventDefault();
                    if (dialog.open) dialog.close(); else open();
                }
            };
            const onClick = (event) => {
                const trigger = event.target.closest?.('[data-ui-command-open]');

                if (!trigger || event.defaultPrevented) return;
                // Değiştirici tuşlu/orta tuş tıklaması tarayıcının "yeni sekmede aç" davranışına bırakılır.
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
                event.preventDefault();
                open(trigger);
            };

            document.addEventListener('keydown', onKeydown);
            document.addEventListener('click', onClick);
            this.release = () => {
                document.removeEventListener('keydown', onKeydown);
                document.removeEventListener('click', onClick);
                window.removeEventListener('pagehide', onPageHide);
            };

            sync();
        },
        destroy() {
            this.release?.();
        },
    }));
}
