/**
 * Gezinme bileşenleri için Alpine kayıtları: açılır menüler (disclosure), mobil menü, dil değiştirici, dil önerisi, duyuru bandı,
 * onay bandı, kurulum istemi, durum şeridi.
 *
 * Tüm bileşenler JS'siz de çalışır (<details>/<summary>, bağlantılar); bu dosya yalnız iyileştirir: dışarı tıklayınca kapanma,
 * Esc, ok tuşları, hover ile açılma, odak yönetimi. Alpine CSP derlemesi kullanıldığı için şablonda satır içi ifade yoktur:
 * her bileşen `x-data="ad"` ile bağlanır ve tüm dinleyiciler `init` içinde kurulur, `destroy` içinde kaldırılır.
 *
 * @param {import('alpinejs').Alpine} Alpine
 */

import { isVisible, visibleFocusables } from './focusable.js';
import releaseFocus from './release-focus.js';

/** Hover ile açılma/kapanma gecikmeleri (ms): fare menüden panele geçerken boşluğu aşsın diye kapanma biraz uzundur. */
const HOVER_OPEN_DELAY = 80;
const HOVER_CLOSE_DELAY = 220;

/** Bir açılır panel açılınca belgeye yayımlanır; diğer menü kökleri kendi açık panellerini kapatır (belge çapında tek açık panel). */
const PANEL_OPENED_EVENT = 'ds:panel-opened';

/** Kurulum kartı kapatılınca yeniden çıkmadan önceki bekleme (gün) ve kartın açılış gecikmesi (ms). */
const INSTALL_DISMISS_DAYS = 14;
const INSTALL_REVEAL_DELAY = 3000;
const INSTALL_DISMISS_KEY = 'ds:install-dismissed';

/** "Bağlantı geri geldi" bildiriminin görünme süresi (ms). */
const ONLINE_NOTICE_MS = 2500;

/**
 * Duyuru bandının kapatılan son sürümünün saklandığı anahtar (duyuru düzenlenince kimliği değişir ve yeniden görünür).
 * `resources/js/boot/announcement.js` aynı anahtarı ilk boyamadan önce okur.
 */
const ANNOUNCEMENT_DISMISS_KEY = 'ds:announcement-dismissed';

/** Dil, onay ve benzeri tercih çerezlerinin ömrü (gün). */
const PREFERENCE_COOKIE_DAYS = 365;

/** Çerez değeri; yoksa null. */
function readCookie(name) {
    const prefix = `${encodeURIComponent(name)}=`;
    const entry = document.cookie.split('; ').find((part) => part.startsWith(prefix));

    return entry ? decodeURIComponent(entry.slice(prefix.length)) : null;
}

/** Tercih çerezi yazar: sunucu okumaz, yalnız tarayıcı ve sonraki ziyaretler için (SameSite=Lax, HTTPS'te Secure). */
function writeCookie(name, value) {
    const secure = window.location.protocol === 'https:' ? '; secure' : '';

    document.cookie = `${encodeURIComponent(name)}=${encodeURIComponent(value)}; path=/; max-age=${PREFERENCE_COOKIE_DAYS * 86400}; samesite=lax${secure}`;
}

/** Olay dinleyicilerini toplar; `dispose` hepsini tek seferde kaldırır. */
function createListeners() {
    const cleanups = [];

    return {
        on(target, type, handler, options) {
            target.addEventListener(type, handler, options);
            cleanups.push(() => target.removeEventListener(type, handler, options));
        },
        dispose() {
            cleanups.splice(0).forEach((cleanup) => cleanup());
        },
    };
}

/** Tüm sayfa için `lg` kırılımı (CSS token'ından okunur; yoksa 64rem). */
function desktopQuery() {
    const lg = getComputedStyle(document.documentElement).getPropertyValue('--breakpoint-lg').trim() || '64rem';

    return window.matchMedia(`(min-width: ${lg})`);
}

/**
 * Açılır menü yöneticisi: kökün içindeki `details[data-disclosure]` öğelerini yönetir.
 *  - Aynı anda tek menü açık kalır; dışarı tıklama, odağın dışarı çıkması ve Esc kapatır.
 *  - `data-hover` (yalnız fare/hassas işaretçi): üzerine gelince açılır; tıklayınca açık KALIR (sabitlenir). Hover ile açık menü
 *    varken Esc belgenin her yerinden kapatır ve odağı taşımaz (WCAG 1.4.13).
 *  - `data-bar`: üst çubuk; Sol/Sağ/Home/End üst düzey öğeler arasında gezer. Aşağı ok paneli açıp ilk bağlantıya gider.
 *  - Panel içinde Yukarı/Aşağı/Home/End bağlantılar arasında gezer.
 *
 * @param {HTMLElement} root
 * @returns {() => void} temizleme işlevi
 */
function attachDisclosure(root) {
    const { on, dispose } = createListeners();
    const hoverOpened = new Set();
    const timers = new Map();
    const hover = root.hasAttribute('data-hover') && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    const items = () => [...root.querySelectorAll('details[data-disclosure]')];
    const openItems = () => items().filter((item) => item.open);
    const summaryOf = (item) => item.querySelector(':scope > summary');
    const linksOf = (item) => visibleFocusables(item).filter((element) => element.matches('a[href]'));
    const itemOf = (element) => element?.closest?.('details[data-disclosure]') ?? null;

    const clearTimer = (item) => {
        clearTimeout(timers.get(item));
        timers.delete(item);
    };

    // Odak menünün dışındayken (örn. gövdede) Esc `keydown` olayı köke uğramaz: dinleyici herhangi bir menü açıkken (hover ile
    // açılmış ya da tıklayıp sabitlenmiş) belgededir ve odağı taşımaz; menü içindeki Esc'yi kök dinleyicisi işler.
    const onDocumentEscape = (event) => {
        if (event.key !== 'Escape' || event.defaultPrevented) {
            return;
        }

        const open = openItems();

        if (open.length > 0) {
            event.preventDefault();
            open.forEach((item) => close(item));
        }
    };

    const syncEscapeListener = () => {
        document[openItems().length > 0 ? 'addEventListener' : 'removeEventListener']('keydown', onDocumentEscape);
    };

    const setHoverOpened = (item, opened) => {
        if (opened) {
            hoverOpened.add(item);
        } else {
            hoverOpened.delete(item);
        }
    };

    const close = (item, restoreFocus = false) => {
        clearTimer(item);
        setHoverOpened(item, false);
        item.open = false;
        syncEscapeListener();

        if (restoreFocus) {
            summaryOf(item)?.focus();
        }
    };

    // Açılan menüyü diğerlerinden ayır: kardeşleri kapat (iç içe olanlar korunur).
    on(root, 'toggle', (event) => {
        const item = itemOf(event.target);

        if (!item || item !== event.target) {
            return;
        }

        syncEscapeListener();

        if (!item.open) {
            setHoverOpened(item, false);

            return;
        }

        items()
            .filter((other) => other !== item && other.open && !other.contains(item) && !item.contains(other))
            .forEach((other) => close(other));

        // Belge çapında tek açık panel: başka bir köke ait (dil menüsü, mega menü) açık paneller de kapanır.
        document.dispatchEvent(new CustomEvent(PANEL_OPENED_EVENT, { detail: { root, item } }));
    }, true);

    // Başka bir kökte panel açılınca bu kökteki açık paneller kapanır.
    const onPanelOpened = (event) => {
        if (event.detail.root !== root) {
            openItems().forEach((item) => close(item));
        }
    };

    document.addEventListener(PANEL_OPENED_EVENT, onPanelOpened);

    // Hover ile açılmış menünün üstüne tıklamak kapatmaz, sabitler.
    on(root, 'click', (event) => {
        const summary = event.target.closest?.('summary');
        const item = summary && itemOf(summary);

        if (!item || summary.parentElement !== item) {
            return;
        }

        clearTimer(item);

        if (hoverOpened.has(item)) {
            event.preventDefault();
            setHoverOpened(item, false);
        }
    });

    if (hover) {
        items().forEach((item) => {
            on(item, 'pointerenter', (event) => {
                if (event.pointerType !== 'mouse') {
                    return;
                }

                clearTimer(item);

                if (!item.open) {
                    timers.set(item, setTimeout(() => {
                        setHoverOpened(item, true);
                        item.open = true;
                    }, HOVER_OPEN_DELAY));
                }
            });

            on(item, 'pointerleave', (event) => {
                if (event.pointerType !== 'mouse') {
                    return;
                }

                clearTimer(item);

                // Yalnız hover ile açılanlar kapanır; sabitlenen ve klavye odağı içinde olanlar açık kalır.
                if (hoverOpened.has(item) && !item.querySelector(':focus-visible')) {
                    timers.set(item, setTimeout(() => close(item), HOVER_CLOSE_DELAY));
                }
            });
        });
    }

    const onDocumentPointerDown = (event) => {
        openItems().filter((item) => !item.contains(event.target)).forEach((item) => close(item));
    };

    document.addEventListener('pointerdown', onDocumentPointerDown);

    // Panel içinde basılı işaretçi: Safari bir bağlantıya tıklayınca odağı ona vermez; odağı bırakan summary'nin `focusout` olayı
    // hedefsiz gelir ve menü fare bırakılmadan (`click` gerçekleşmeden) kapanırdı. Basış sürerken `focusout` yok sayılır.
    // Dokunmatikte uyumluluk olayları `pointerup`tan sonra gelir: basış `click` ile ya da kısa bir gecikmeyle biter.
    let pressedItem = null;
    const releasePress = () => {
        pressedItem = null;
    };

    on(root, 'pointerdown', (event) => {
        pressedItem = itemOf(event.target);
    });
    on(document, 'click', releasePress, true);
    on(document, 'pointerup', () => setTimeout(releasePress, 400));
    on(document, 'pointercancel', releasePress);

    // Klavyeyle odak menüden çıkınca kapan. Hedef yoksa (odak tarayıcı kromuna ya da gövdeye gitti) odağın son yeri sorgulanır;
    // fare tıklaması bu yola girmez, onu pointerdown yönetir.
    on(root, 'focusout', (event) => {
        const item = itemOf(event.target);

        if (!item?.open || (pressedItem !== null && item.contains(pressedItem))) {
            return;
        }

        if (event.relatedTarget instanceof Node) {
            if (!item.contains(event.relatedTarget)) {
                close(item);
            }

            return;
        }

        setTimeout(() => {
            if (item.open && !hoverOpened.has(item) && pressedItem === null && !item.contains(document.activeElement)) {
                close(item);
            }
        });
    });

    on(root, 'keydown', (event) => {
        if (event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey) {
            return;
        }

        const { key, target } = event;
        const item = itemOf(target);
        const onSummary = target.matches('summary') && item !== null && target.parentElement === item;

        if (key === 'Escape') {
            const open = item?.open ? item : openItems().at(-1);

            if (open) {
                event.preventDefault();
                close(open, open.contains(document.activeElement));
            }

            return;
        }

        if (onSummary && key === 'ArrowDown') {
            event.preventDefault();
            setHoverOpened(item, false);
            item.open = true;
            linksOf(item)[0]?.focus();

            return;
        }

        if (root.hasAttribute('data-bar') && target.matches('[data-nav-focus]') && ['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(key)) {
            const stops = [...root.querySelectorAll('[data-nav-focus]')].filter((element) => element.getClientRects().length > 0);
            const index = stops.indexOf(target);
            const next = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: stops.length - 1 }[key];

            event.preventDefault();
            openItems().forEach((open) => close(open));
            stops[(next + stops.length) % stops.length]?.focus();

            return;
        }

        if (item?.open && !onSummary && target.matches('a[href]') && ['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(key)) {
            const links = linksOf(item);
            const index = links.indexOf(target);
            const next = { ArrowDown: index + 1, ArrowUp: index - 1, Home: 0, End: links.length - 1 }[key];

            event.preventDefault();
            links[(next + links.length) % links.length]?.focus();
        }
    });

    // Geri/ileri (bfcache) ile dönülen sayfada menü açık kalmasın.
    const onPageShow = (event) => {
        if (event.persisted) {
            openItems().forEach((item) => close(item));
        }
    };

    window.addEventListener('pageshow', onPageShow);

    return () => {
        dispose();
        timers.forEach((timer) => clearTimeout(timer));
        document.removeEventListener('pointerdown', onDocumentPointerDown);
        document.removeEventListener('keydown', onDocumentEscape);
        document.removeEventListener(PANEL_OPENED_EVENT, onPanelOpened);
        window.removeEventListener('pageshow', onPageShow);
    };
}

/**
 * Üst çubuk menüsü: satıra sığmayan öğeleri (sondan başlayarak, ilki hariç) "Daha Fazla" menüsüne taşır. Asıl öğeler DOM'da
 * gizlenir, menüye bağlantılarının kopyası yazılır; alt menülü öğe başlığı altında bağlantılarıyla listelenir.
 *
 * @param {HTMLElement} nav
 * @returns {() => void}
 */
function fitHeaderList(nav) {
    const list = nav.querySelector(':scope > ul');
    const more = list?.querySelector(':scope > .ui-header-more');

    if (!more) {
        return () => {};
    }

    const menu = more.querySelector('.ui-nav-menu');
    const items = [...list.children].filter((item) => item !== more);
    const element = (tag, className, text) => Object.assign(document.createElement(tag), { className, textContent: text });
    const entry = (child) => {
        const row = document.createElement('li');

        row.append(child);

        return row;
    };
    const copy = (link) => {
        const anchor = element('a', 'ui-nav-menu-link', '');
        const title = link.querySelector('.ui-mega-link-title, .ui-nav-menu-title') ?? link;
        const description = link.querySelector('.ui-mega-link-desc, .ui-nav-menu-desc');

        ['href', 'target', 'rel', 'aria-current'].filter((name) => link.hasAttribute(name))
            .forEach((name) => anchor.setAttribute(name, link.getAttribute(name)));
        anchor.append(element('span', 'ui-nav-menu-title', title.textContent.trim()));

        // Açıklama mega menüdeki gibi korunur: aynı bilgi iki genişlikte aynı içerikle sunulur.
        if (description) {
            anchor.append(element('span', 'ui-nav-menu-desc', description.textContent.trim()));
        }

        return anchor;
    };
    let headingCount = 0;
    const entries = (item) => {
        const group = item.querySelector(':scope > details');

        if (!group) {
            return [...item.querySelectorAll(':scope > a')].map((link) => entry(copy(link)));
        }

        // Alt menülü öğe: adlandırılmış alt liste (ekran okuyucu grup adını ve öge sayısını duyurur).
        const heading = element('p', 'ui-nav-menu-heading', group.querySelector(':scope > summary').childNodes[0].textContent.trim());
        const sublist = document.createElement('ul');
        const seen = new Set();
        const links = [...group.querySelectorAll('a[href]')].filter((link) => !seen.has(link.href) && seen.add(link.href));

        heading.id = `${nav.id || 'ui-nav'}-more-heading-${headingCount += 1}`;
        sublist.setAttribute('aria-labelledby', heading.id);
        sublist.append(...links.map((link) => entry(copy(link))));

        const row = entry(heading);

        row.append(sublist);

        return [row];
    };

    const fit = () => {
        if (nav.clientWidth === 0) {
            return;
        }

        items.forEach((item) => { item.hidden = false; });
        more.hidden = true;
        menu.replaceChildren();
        nav.dataset.fitted = '';

        if (list.scrollWidth <= nav.clientWidth) {
            return;
        }

        const moved = [];
        more.hidden = false;

        while (list.scrollWidth > nav.clientWidth && moved.length < items.length - 1) {
            const item = items[items.length - 1 - moved.length];

            item.hidden = true;
            moved.unshift(item);
        }

        menu.append(...moved.flatMap(entries));

        const current = moved.some((item) => item.querySelector('[data-active], [aria-current="page"]'));
        more.querySelector(':scope > details').toggleAttribute('data-active', current);
        more.querySelector('[data-more-current]').hidden = !current;
    };

    const observer = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(fit);

    observer?.observe(nav);
    document.fonts?.ready.then(fit);
    fit();

    return () => observer?.disconnect();
}

/**
 * Mobil menü: <details> paneli. Esc ve bağlantı tıklaması kapatır, masaüstü genişliğine geçince kapanır. Açıkken pencere
 * modaldır: menü kökünden <body>'ye kadar her düzeydeki kardeşler `inert` olur (önceki değerleri geri yüklenir) ve Tab odağı
 * marka bağlantısı ile menü arasında döner; böylece klavye ve işaretçi aynı öğelere ulaşır (sayfa kaydırması ve alt sekme
 * çubuğu CSS ile kapanır).
 *
 * @param {HTMLDetailsElement} details
 * @returns {() => void}
 */
function attachMobileMenu(details) {
    const { on, dispose } = createListeners();
    const summary = details.querySelector(':scope > summary');
    const desktop = desktopQuery();
    const previous = new Map();

    /** Menü açıkken de kullanılan öğeler: marka bağlantısı ve üst katmana çıkan pencereler/bölgeler. */
    const KEPT = 'script, template, style, dialog, .ui-header-brand, .ui-command-root, .ui-toaster';

    const background = () => {
        const nodes = [];

        for (let node = details; node.parentElement && node !== document.body; node = node.parentElement) {
            nodes.push(...[...node.parentElement.children].filter((sibling) => sibling !== node && !sibling.matches(KEPT)));
        }

        return nodes;
    };

    const syncInert = () => {
        if (!details.open) {
            previous.forEach((value, node) => { node.inert = value; });
            previous.clear();

            return;
        }

        background().filter((node) => !previous.has(node)).forEach((node) => {
            previous.set(node, node.inert);
            node.inert = true;
        });
    };

    /** Odak döngüsünün durakları: görünen marka bağlantısı, ardından menü. */
    const stops = () => {
        const brand = details.parentElement?.querySelector(':scope > .ui-header-brand');

        return [...(brand && isVisible(brand) ? [brand] : []), ...visibleFocusables(details)];
    };

    const close = (restoreFocus = false) => {
        if (!details.open) {
            return;
        }

        details.open = false;
        syncInert();

        if (restoreFocus) {
            summary.focus();
        }
    };

    // Dinleyici belgede durur: panelin boş bir yerine tıklanınca odak gövdeye düşer ve olay `details` üzerinden geçmez.
    on(document, 'keydown', (event) => {
        if (!details.open || event.defaultPrevented || document.querySelector('dialog:modal')) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            close(true);

            return;
        }

        if (event.key === 'Tab') {
            const loop = stops();
            const index = loop.indexOf(document.activeElement);

            event.preventDefault();

            if (index === -1) {
                (event.shiftKey ? loop.at(-1) : loop[0])?.focus();
            } else {
                loop[(index + (event.shiftKey ? -1 : 1) + loop.length) % loop.length].focus();
            }
        }
    });

    on(details, 'toggle', () => {
        syncInert();

        // Panel görünüm penceresinin üstüne sabittir: yapışkan olmayan üst çubuk kaydırılmışsa panel onunla hizalanamaz,
        // bu yüzden menü açılırken sayfa başına dönülür.
        if (details.open && getComputedStyle(details.closest('.ui-header') ?? details).position !== 'sticky') {
            window.scrollTo({ top: 0, behavior: 'instant' });
        }
    });

    on(details, 'click', (event) => {
        const link = event.target.closest?.('.ui-mobile-menu-panel a[href]');

        if (!link) {
            return;
        }

        close();

        // Aynı sayfadaki bir hedefe giden bağlantıda panel kapanınca odak gövdeye düşmesin: hedefe taşınır (WCAG 2.4.3).
        if (link.hash && link.pathname === window.location.pathname) {
            let id = link.hash.slice(1);

            try {
                id = decodeURIComponent(id);
            } catch {
                // Bozuk kaçışlı bağlantı: ham değerle aranır.
            }

            const target = document.getElementById(id);

            target?.setAttribute('tabindex', target.getAttribute('tabindex') ?? '-1');
            target?.focus({ preventScroll: true });
        }
    });

    on(desktop, 'change', (event) => event.matches && close());
    on(window, 'pageshow', (event) => event.persisted && close());

    return () => {
        details.open = false;
        syncInert();
        dispose();
    };
}

/**
 * Dil değiştirici: açılır menü davranışı + (istenirse) seçilen dili çereze yazma.
 * Çerez adı `data-remember` ile dışarıdan gelir; sunucu bir sonraki istekte tercihi okuyabilir.
 *
 * @param {HTMLElement} root
 * @returns {() => void}
 */
function attachLanguageSwitcher(root) {
    const { on, dispose } = createListeners();
    const disposeDisclosure = attachDisclosure(root);
    const cookie = root.dataset.remember;
    const initialAlign = root.dataset.align === 'start' ? 'start' : 'end';

    // Açılan panel görünüm penceresine sığmıyorsa hizayı çevir (tetikleyicinin sol/sağ konumundan bağımsız güvenli açılış).
    on(root, 'toggle', (event) => {
        const details = event.target;
        const panel = details.querySelector?.('.ui-lang-panel');

        if (!panel || !details.open) {
            return;
        }

        const isClipped = () => {
            const rect = panel.getBoundingClientRect();

            return rect.left < 0 || rect.right > document.documentElement.clientWidth;
        };

        root.dataset.align = initialAlign;

        if (isClipped()) {
            root.dataset.align = initialAlign === 'start' ? 'end' : 'start';
        }
    }, true);

    if (cookie) {
        on(root, 'click', (event) => {
            const link = event.target.closest?.('a[data-locale]');

            if (link) {
                writeCookie(cookie, link.dataset.locale);
            }
        });
    }

    return () => {
        disposeDisclosure();
        dispose();
    };
}

/**
 * Dil önerisi: ana dil kökünde, kayıtlı dil tercihi (çerez) başka bir dilse o dilin önerisini gösterir (ilk gösterim
 * `public/boot/language-suggestion.js` ile boyamadan önce yapılmıştır; buradaki eşitleme aynı sonucu verir). YÖNLENDİRME YAPMAZ;
 * yalnız bağlantı sunar. Kapatılınca tercih ana dile yazılır, öneri bir daha çıkmaz.
 *
 * @param {HTMLElement} root
 * @returns {() => void}
 */
function attachLanguageSuggestion(root) {
    const { on, dispose } = createListeners();
    const preferred = readCookie(root.dataset.cookie);
    const item = [...root.querySelectorAll('[data-locale]')].find((candidate) => candidate.dataset.locale === preferred);

    if (item && preferred !== root.dataset.default) {
        item.hidden = false;
        root.hidden = false;
    }

    on(root, 'click', (event) => {
        if (event.target.closest?.('[data-suggest-dismiss]')) {
            writeCookie(root.dataset.cookie, root.dataset.default);
            releaseFocus(root);
            root.hidden = true;
        }
    });

    return dispose;
}

/**
 * Duyuru bandı: kapatma düğmesi yalnız JS varken görünür. Kapatılan duyurunun kimliği saklanır; duyuru düzenlenip kimliği
 * değişince yeniden görünür. İlk boyamadaki gizleme `<head>` betiğinindir; burada düğme, kapatma ve geri/ileri önbelleği vardır.
 *
 * @param {HTMLElement} root
 * @returns {() => void}
 */
function attachAnnouncementBar(root) {
    const { on, dispose } = createListeners();
    const button = root.querySelector('[data-announcement-dismiss]');
    const id = root.dataset.announcementId;

    const dismissedId = () => {
        try {
            return localStorage.getItem(ANNOUNCEMENT_DISMISS_KEY);
        } catch {
            return null;
        }
    };

    if (button) {
        const sync = () => {
            root.hidden = dismissedId() === id;
        };

        sync();
        button.removeAttribute('data-pending');

        // Geri/ileri önbelleğinden dönen sayfa, sonradan başka sayfada kapatılan duyuruyu hâlâ gösteriyor olabilir.
        on(window, 'pageshow', (event) => event.persisted && sync());

        on(button, 'click', () => {
            try {
                localStorage.setItem(ANNOUNCEMENT_DISMISS_KEY, id);
            } catch {
                // Depolama kapalıysa duyuru yalnız bu sayfada gizlenir; sonraki sayfada yeniden çıkması zararsızdır.
            }

            releaseFocus(root);
            root.hidden = true;
        });
    }

    return dispose;
}

/**
 * Sabit bandın (onay, kurulum kartı) kapladığı yüksekliği kök öğedeki CSS değişkenine yazar; CSS bu değerle kaydırma payını
 * ve sayfa alt dolgusunu ayırır, böylece klavyeyle odaklanan öğe bandın altında kalmaz (WCAG 2.4.11). Gizli ya da akışta
 * (kısa görünüm) duran bant yer ayırmaz.
 *
 * @param {HTMLElement} band
 * @param {string} property
 * @returns {() => void}
 */
function reserveBand(band, property) {
    const { on, dispose } = createListeners();
    const root = document.documentElement;

    const update = () => {
        const height = getComputedStyle(band).position === 'fixed' ? band.offsetHeight : 0;

        band.toggleAttribute('data-reserve', height > 0);

        if (height > 0) {
            root.style.setProperty(property, `${height}px`);
        } else {
            root.style.removeProperty(property);
        }
    };

    const observer = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(update);

    observer?.observe(band);
    on(window, 'resize', update);
    update();

    return () => {
        observer?.disconnect();
        root.style.removeProperty(property);
        dispose();
    };
}

/**
 * Onay bandı: karar yoksa görünür; "Kabul" / "Reddet" kararı çerezde saklar, `ds:consent` olayıyla duyurur ve bandı kapatır.
 * Karar verilmiş ziyaretçide sayfa açılışında da aynı olay yayımlanır; izleme betikleri tek yerden karar verebilir.
 * Sayfadaki `[data-consent-open]` düğmeleri (alt bilgi) bandı yeniden açar: odak banda gider, karar ya da Esc sonrası düğmeye döner.
 *
 * @param {HTMLElement} root
 * @returns {() => void}
 */
function attachConsentBanner(root) {
    const { on, dispose } = createListeners();
    const cookie = root.dataset.cookie;
    const announce = (status) => window.dispatchEvent(new CustomEvent('ds:consent', { detail: { status } }));
    const saved = readCookie(cookie);
    let opener = null;

    // Düğmeler JS'siz işlevsiz olacağından satırlarıyla birlikte gizli basılır.
    document.querySelectorAll('[data-consent-item]').forEach((item) => { item.hidden = false; });

    const close = () => {
        if (opener?.isConnected && root.contains(document.activeElement)) {
            opener.focus();
        } else {
            releaseFocus(root);
        }

        opener = null;
        root.hidden = true;
    };

    if (saved === 'granted' || saved === 'denied') {
        announce(saved);
    } else {
        root.hidden = false;
    }

    const release = reserveBand(root, '--ui-consent-block');

    on(root, 'click', (event) => {
        const choice = event.target.closest?.('[data-consent]')?.dataset.consent;

        if (choice) {
            writeCookie(cookie, choice);
            close();
            announce(choice);
        }
    });

    // Yeniden açılan bant karar değiştirmeden Esc ile kapanır; ilk karar için Esc yoktur (karar bekleniyor).
    on(root, 'keydown', (event) => {
        if (event.key === 'Escape' && opener) {
            event.preventDefault();
            close();
        }
    });

    on(document, 'click', (event) => {
        const trigger = event.target.closest?.('[data-consent-open]');

        if (trigger) {
            opener = trigger;
            root.hidden = false;
            root.setAttribute('tabindex', '-1');
            root.focus({ preventScroll: true });
        }
    });

    return () => {
        release();
        dispose();
    };
}

/** Kurulum olayı bileşenden önce gelebilir: modül yüklenirken yakalanır, bileşen bağlanınca devralır. */
let capturedInstallEvent = null;

/** Yüklü (uygulama penceresinde) çalışıp çalışmadığı. */
const isStandalone = () => navigator.standalone === true
    || ['standalone', 'fullscreen', 'minimal-ui', 'window-controls-overlay'].some((mode) => window.matchMedia(`(display-mode: ${mode})`).matches);

const userAgent = navigator.userAgent;
const isIos = /iPhone|iPad|iPod/i.test(userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
const isMacSafari = !isIos && /Macintosh/i.test(userAgent) && /Safari/i.test(userAgent) && !/Chrome|Chromium|Edg|OPR|Firefox/i.test(userAgent);

/** Kart daha önce kapatıldıysa ve bekleme süresi dolmadıysa true. */
function installDismissed() {
    try {
        return Date.now() - Number(localStorage.getItem(INSTALL_DISMISS_KEY) ?? 0) < INSTALL_DISMISS_DAYS * 86400000;
    } catch {
        return false;
    }
}

/**
 * Kurulum istemi: Chromium'da `beforeinstallprompt`, iOS/macOS Safari'de rehber penceresi. Yüklüyse hiçbir şey göstermez.
 * Sayfadaki `[data-install-trigger]` düğmeleri kurulum mümkün olunca görünür ve aynı akışı başlatır.
 *
 * @param {HTMLElement} root
 * @returns {() => void}
 */
function attachInstallPrompt(root) {
    const { on, dispose } = createListeners();
    const card = root.querySelector('[data-install-card]');
    const dialog = root.querySelector('[data-install-guide]');
    const triggers = () => document.querySelectorAll('[data-install-trigger]');

    let deferred = capturedInstallEvent;
    let installed = isStandalone();
    let revealed = false;

    const canInstall = () => !installed && (deferred !== null || isIos || isMacSafari);

    const sync = () => {
        const available = canInstall();

        const showCard = available && revealed && !installDismissed();

        // Odağı taşıyan öğe gizlenecekse odak önce komşuya verilir (WCAG 2.4.3); gizlenen öğe odağı tutup <body>'ye düşürmesin.
        triggers().forEach((trigger) => {
            if (!available) {
                releaseFocus(trigger);
            }
            trigger.hidden = !available;
        });
        if (!showCard) {
            releaseFocus(card);
        }
        card.hidden = !showCard;
    };

    const openGuide = () => {
        const kind = isMacSafari ? 'mac' : 'ios';

        dialog.querySelectorAll('[data-guide]').forEach((list) => {
            list.hidden = list.dataset.guide !== kind;
        });

        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }
    };

    const install = async () => {
        if (deferred) {
            const prompt = deferred;

            deferred = null;
            capturedInstallEvent = null;
            sync();
            // Tarayıcı istemi reddederse (`InvalidStateError`) yakalanmamış söz reddi oluşmasın; kullanıcı kartı yeniden görmez.
            await prompt.prompt().catch(() => {});

            return;
        }

        openGuide();
    };

    on(window, 'ds:install-available', () => {
        deferred = capturedInstallEvent;
        sync();
    });

    on(window, 'appinstalled', () => {
        installed = true;
        deferred = null;
        sync();
    });

    on(window.matchMedia('(display-mode: standalone)'), 'change', () => {
        installed = isStandalone();
        sync();
    });

    on(document, 'click', (event) => {
        if (event.target.closest?.('[data-install-trigger], [data-install-action]')) {
            event.preventDefault();
            install();

            return;
        }

        if (event.target.closest?.('[data-install-dismiss]')) {
            try {
                localStorage.setItem(INSTALL_DISMISS_KEY, String(Date.now()));
            } catch {
                // Depolama kapalıysa kart sonraki sayfada yeniden çıkabilir; zararsızdır.
            }

            sync();
        }
    });

    const release = reserveBand(card, '--ui-install-block');

    // Kart sayfa açılır açılmaz değil, kısa bir süre sonra çıkar (ilk boyamayı ve ilk etkileşimi bölmesin).
    const reveal = setTimeout(() => {
        revealed = true;
        sync();
    }, INSTALL_REVEAL_DELAY);

    sync();

    return () => {
        clearTimeout(reveal);
        release();
        dispose();
    };
}

/** Yeni çalışan devralmayı onaylamazsa "Yenile" düğmesinin sayfayı yine de yenilemesi için beklenen süre (ms). */
const STATUS_RELOAD_FALLBACK_MS = 2500;

/**
 * Durum şeridi: çevrimdışı / bağlantı geri geldi / yeni sürüm hazır. Yeni sürümde "Yenile" bekleyen worker'ı devralır.
 *
 * @param {HTMLElement} root
 * @returns {() => void}
 */
function attachStatusBanner(root) {
    const { on, dispose } = createListeners();
    const inner = root.querySelector('[data-status-inner]');
    const refresh = root.querySelector('[data-status-refresh]');

    let updateReady = false;
    let waiting = null;
    let registrationRef = null;
    let onlineTimer = null;
    // Bileşen yıkıldıktan sonra çözülen `serviceWorker.ready` yeni dinleyici bağlamasın.
    let disposed = false;

    const show = (state) => {
        inner.hidden = false;
        inner.dataset.state = state;
        root.querySelectorAll('[data-message]').forEach((message) => {
            message.hidden = message.dataset.message !== state;
        });
        root.querySelectorAll('[data-for]').forEach((icon) => {
            icon.toggleAttribute('hidden', icon.dataset.for !== state);
        });
        refresh.hidden = state !== 'update';
    };

    const render = () => {
        clearTimeout(onlineTimer);

        if (!navigator.onLine) {
            show('offline');
        } else if (updateReady) {
            show('update');
        } else {
            inner.hidden = true;
        }
    };

    const markUpdate = (worker = null) => {
        waiting = worker ?? waiting;
        updateReady = true;
        render();
    };

    const watchRegistration = (registration) => {
        if (disposed) return;

        registrationRef = registration;

        const check = () => {
            if (registration.waiting && navigator.serviceWorker.controller) {
                markUpdate(registration.waiting);
            }
        };

        check();
        on(registration, 'updatefound', () => {
            const worker = registration.installing;

            if (worker) {
                on(worker, 'statechange', () => worker.state === 'installed' && check());
            }
        });
    };

    on(window, 'offline', render);
    // bfcache'ten dönen sayfada `online`/`offline` olayları teslim edilmemiş olabilir: durum şeridi yeniden eşitlenir.
    on(window, 'pageshow', (event) => {
        if (event.persisted) {
            render();
        }
    });
    on(window, 'online', () => {
        if (updateReady) {
            render();

            return;
        }

        show('online');
        onlineTimer = setTimeout(render, ONLINE_NOTICE_MS);
    });

    on(refresh, 'click', () => {
        if (!('serviceWorker' in navigator)) {
            window.location.reload();

            return;
        }

        // Güncel bekleyen çalışan kayıttan okunur: derleme sıklaştıkça eski başvuru `redundant` kalır ve ona gönderilen ileti sessizce kaybolur.
        const worker = registrationRef?.waiting ?? (waiting?.state === 'installed' ? waiting : null);

        if (!worker) {
            // Bekleyen çalışan kalmadı (başka sekme devraldı ya da yenisiyle değişti): sayfayı yenilemek yeterlidir.
            window.location.reload();

            return;
        }

        let reloading = false;
        const reload = () => {
            if (!reloading) {
                reloading = true;
                window.location.reload();
            }
        };

        navigator.serviceWorker.addEventListener('controllerchange', reload);
        worker.postMessage({ type: 'SKIP_WAITING' });
        // Devralma gelmezse (çalışan yanıt vermedi) düğme sessiz kalmaz: kısa süre sonra sayfa yenilenir.
        setTimeout(reload, STATUS_RELOAD_FALLBACK_MS);
    });

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.ready.then(watchRegistration).catch(() => {});
    }

    render();

    return () => {
        disposed = true;
        clearTimeout(onlineTimer);
        dispose();
    };
}

/**
 * Yapışkan üst çubuk: çubuk yüksekliğini `--ui-header-live` değişkenine yazar (yazı büyütme, uzayan marka ya da menü satırı). CSS bu
 * değerle mega menü, mobil panel ve kenar çubuğu ofsetlerini ayarlar; böylece sabit `--header-height` varsayımı kayma yapmaz.
 *
 * @param {HTMLElement} header
 * @returns {() => void}
 */
function trackHeaderHeight(header) {
    const root = document.documentElement;
    const bar = header.querySelector(':scope > .ui-header-bar') ?? header;
    const sides = [':scope > .ui-header-brand', ':scope > .ui-header-actions'].map((selector) => bar.querySelector(selector));
    const update = () => {
        root.style.setProperty('--ui-header-live', `${bar.offsetHeight}px`);

        // Yan kolonlar eşitlenir: menü, marka ve aksiyon genişliğinden bağımsız çubuğun tam ortasında durur.
        bar.style.removeProperty('--ui-header-side');
        const side = Math.max(...sides.map((element) => element?.scrollWidth ?? 0));

        if (side > 0) {
            bar.style.setProperty('--ui-header-side', `${side}px`);
        }
    };
    const observer = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(update);

    observer?.observe(bar);
    sides.forEach((element) => element && observer?.observe(element));
    update();

    return () => {
        observer?.disconnect();
        bar.style.removeProperty('--ui-header-side');
        root.style.removeProperty('--ui-header-live');
    };
}

export default function register(Alpine) {
    // `beforeinstallprompt` bileşen bağlanmadan önce gelebilir; tarayıcının kendi küçük istemi bastırılıp olay saklanır.
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        capturedInstallEvent = event;
        window.dispatchEvent(new CustomEvent('ds:install-available'));
    });

    // Her bileşen: `init` dinleyicileri kurar ve temizleme işlevini saklar; `destroy` onu çağırır.
    const define = (name, attach) => Alpine.data(name, () => ({
        dispose: null,
        init() {
            this.dispose = attach(this.$el);
        },
        destroy() {
            this.dispose?.();
        },
    }));

    define('disclosure', (root) => {
        const releases = [attachDisclosure(root), ...(root.hasAttribute('data-bar') ? [fitHeaderList(root)] : [])];

        return () => releases.forEach((release) => release());
    });
    define('siteHeader', trackHeaderHeight);
    define('languageSwitcher', attachLanguageSwitcher);
    define('languageSuggestion', attachLanguageSuggestion);
    define('announcementBar', attachAnnouncementBar);
    define('consentBanner', attachConsentBanner);
    define('mobileMenu', attachMobileMenu);
    define('installPrompt', attachInstallPrompt);
    define('statusBanner', attachStatusBanner);
}
