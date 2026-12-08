/**
 * Stil rehberi iyileştirmeleri (yalnız rehber sayfalarında yüklenir; genel site paketine girmez).
 *  1. Ölçek kanıtı: işaretli öğelerin tarayıcıdaki GERÇEK hesaplanmış boyutu token'dan beklenenle karşılaştırılır.
 *  2. Toast deneme düğmeleri: `ui:toast` olayını yayar (JS yokken düğmeler `hidden` kalır).
 *  3. Durum matrisi: gerçek `:hover`, `:focus` ve `:active` kuralları kopyalanıp durum hücresindeki denetime sabitlenir.
 *  4. Bileşen dizini araması: form JS'siz sunucuda süzer; betik aynı listeyi yazarken süzer (`/` tuşu aramaya odaklanır).
 *  5. Demo bağlantıları: örnek sahnelerdeki sahte adresler (`/contact`, `#...`) kataloğu terk etmez.
 * Sayfa JS'siz de tam gelir; bu dosya yalnız ölçüm ve deneme etkileşimini ekler.
 */

/** Ölçülen ile beklenen arasındaki kabul edilen fark (alt piksel yuvarlaması için). */
const TOLERANCE_PX = 0.5;

/** Hesaplanmış değeri sayıya çevirir ("14px" => 14); sayı değilse NaN ("normal" gibi). */
const toPixels = (value) => Number.parseFloat(value);

/** 14.00 => "14", 13.5 => "13.5" */
const format = (value) => `${Number.isFinite(value) ? Number(value.toFixed(2)) : '?'}px`;

/**
 * Kullanıcının tarayıcı yazı boyutu tercihi (px): `medium` anahtar sözcüğü tercihi izler. Token değerleri rem olduğundan beklenen
 * piksel, tercihle çarpılarak bulunur; varsayılan olmayan tercihte (örn. 20px) ölçüm yanlış "başarısız" vermez.
 */
function userBaseSize() {
    const probe = document.createElement('span');

    probe.className = 'sg-font-probe';
    probe.hidden = true;
    document.body.append(probe);

    const size = toPixels(getComputedStyle(probe).fontSize);

    probe.remove();

    return size;
}

/** Bir satırdaki ölçüm öğesinin istenen CSS özelliklerinin hesaplanmış piksel değerleri. */
function measure(probe) {
    const target = probe.dataset.sgTarget === 'root' ? document.documentElement : probe;
    const pseudo = probe.dataset.sgPseudo || null;
    const style = getComputedStyle(target, pseudo);

    return probe.dataset.sgProps.split(',').map((property) => toPixels(style.getPropertyValue(property.trim())));
}

/** Satırı ölçer, sonucu ve durumu yazar; geçtiyse true döner. */
function checkRow(row) {
    const probe = row.querySelector('[data-sg-probe]');
    const output = row.querySelector('[data-sg-measured]');
    const status = row.querySelector('[data-sg-status]');

    if (!probe || !output || !status) {
        return null;
    }

    const measured = measure(probe);
    const separator = probe.dataset.sgProps.includes('width') ? ' × ' : ' / ';
    const minimum = probe.dataset.sgMinRem ? toPixels(probe.dataset.sgMinRem) * userBaseSize() : (probe.dataset.sgMin ? toPixels(probe.dataset.sgMin) : null);
    // `data-sg-expect-rem`: rem cinsinden beklenen değerler (tercihle çarpılır); `data-sg-expect`: sabit piksel.
    const expected = probe.dataset.sgExpectRem
        ? probe.dataset.sgExpectRem.split(',').map((rem) => toPixels(rem) * userBaseSize())
        : (probe.dataset.sgExpect ? probe.dataset.sgExpect.split(',').map(toPixels) : []);

    const passed = minimum !== null
        ? measured.every((value) => value >= minimum - TOLERANCE_PX)
        : measured.every((value, index) => Math.abs(value - expected[index]) <= TOLERANCE_PX);

    output.textContent = measured.map(format).join(separator);
    status.textContent = passed ? status.dataset.sgPass : status.dataset.sgFail;
    status.dataset.state = passed ? 'pass' : 'fail';

    const visual = row.querySelector('[data-sg-visual]');

    if (visual) {
        const box = probe.getBoundingClientRect();
        visual.textContent = `${format(box.width)}${separator}${format(box.height)}`;
    }

    return passed;
}

/** Ölçek kanıtı sayfasındaki tüm satırları, görünüm penceresi bilgisini ve özet sayacını günceller. */
function updateScaleProof() {
    const rows = [...document.querySelectorAll('[data-sg-row]')];

    if (rows.length === 0) {
        return;
    }

    const results = rows.map(checkRow).filter((result) => result !== null);
    const passed = results.filter(Boolean).length;

    const write = (selector, text) => {
        const value = document.querySelector(selector)?.querySelector('.ui-stat-value');

        if (value) {
            value.textContent = text;
        }
    };

    write('[data-sg-viewport="width"]', `${window.innerWidth}px`);
    write('[data-sg-viewport="ratio"]', String(window.devicePixelRatio));
    write('[data-sg-summary]', `${passed} / ${results.length}`);
}

/** Pencere boyutu değişince ölçümü tazeler (ölçülen değerlerin DEĞİŞMEDİĞİ görülür). */
function watchViewport() {
    let frame = 0;

    window.addEventListener('resize', () => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(updateScaleProof);
    });
}

/** Toast deneme düğmelerini görünür yapar ve tıklanınca `ui:toast` olayını yayar. */
function bindToastButtons() {
    const buttons = [...document.querySelectorAll('[data-sg-toast]')];

    buttons.forEach((button) => {
        button.hidden = false;
    });

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-sg-toast]');

        if (!button) {
            return;
        }

        document.dispatchEvent(new CustomEvent('ui:toast', {
            detail: {
                variant: button.dataset.sgToast,
                title: button.dataset.title,
                description: button.dataset.description,
            },
        }));
    });
}

/** Sahte sınıf => durum hücresindeki denetimde aynı kuralları tetikleyen nitelik değeri. */
const FORCED_STATES = [
    [/:hover(?![\w-])/g, 'hover'],
    [/:focus-visible(?![\w-])/g, 'focus'],
    [/:focus-within(?![\w-])/g, 'focus'],
    [/:focus(?![\w-])/g, 'focus'],
    [/:active(?![\w-])/g, 'pressed'],
];

/** Stil kuralını (iç içe grup kurallarıyla) sabitlenmiş durum kopyasına çevirir; durum içermiyorsa boş döner. */
function forceRule(rule) {
    const text = rule.cssText;

    // Grup kuralları (@layer, @media, @supports, @container): sarmalayıcı korunur, içi dönüştürülür.
    if (!rule.selectorText && rule.cssRules) {
        const inner = [...rule.cssRules].map(forceRule).join('');

        return inner ? `${text.slice(0, text.indexOf('{'))}{${inner}}` : '';
    }

    if (!rule.selectorText) {
        return '';
    }

    const forced = FORCED_STATES.reduce((css, [pseudo, state]) => css.replace(pseudo, `[data-sg-force~="${state}"]`), text);

    return forced === text ? '' : forced;
}

/**
 * Bir stil sayfasının kuralları. Başka kökenden gelen sayfa (geliştirmede Vite, canlıda CDN) `cssRules` okumayı reddeder; o zaman
 * metni CORS ile alıp ayrıştırılır. Hiçbir yoldan okunamayan sayfa atlanır (durum önizlemesi o sayfa olmadan çalışır).
 */
async function readRules(sheet) {
    try {
        return [...sheet.cssRules];
    } catch {
        if (!sheet.href) {
            return [];
        }
    }

    try {
        const response = await fetch(sheet.href, { headers: { Accept: 'text/css,*/*;q=0.1' } });
        const copy = new CSSStyleSheet();

        copy.replaceSync(await response.text());

        return [...copy.cssRules];
    } catch {
        return [];
    }
}

/** Durum hücrelerindeki denetimleri işaretler ve kopya kuralları yapılandırılmış stil sayfasıyla ekler. */
async function bindStateMatrix() {
    const cells = [...document.querySelectorAll('[data-sg-state]')].filter((cell) => ['hover', 'focus', 'pressed'].includes(cell.dataset.sgState));

    if (cells.length === 0) {
        return;
    }

    const rules = (await Promise.all([...document.styleSheets].map(readRules))).flat();
    const css = rules.map(forceRule).join('\n');

    // Kural okunamadıysa hover/focus/pressed hücreleri "varsayılan" ile aynı görünür: yanlış bilgi vermek yerine gizlenir ve not düşülür.
    if (css.trim() === '') {
        cells.forEach((cell) => {
            cell.closest('.sg-cell')?.setAttribute('hidden', '');
        });
        document.querySelectorAll('[data-sg-states-note]').forEach((note) => {
            note.hidden = false;
        });

        return;
    }

    const sheet = new CSSStyleSheet();

    sheet.replaceSync(css);
    document.adoptedStyleSheets = [...document.adoptedStyleSheets, sheet];

    cells.forEach((cell) => {
        const control = cell.querySelector('a[href], button, input:not([type="hidden"]), select, textarea');

        // Durum denetimden çerçevesine kadar yayılır: `.grup:hover .parca` ve `:focus-within` kuralları da eşleşir.
        for (let node = control; node && node !== cell; node = node.parentElement) {
            node.dataset.sgForce = cell.dataset.sgState;
        }
    });
}

/**
 * Aramada karşılaştırma biçimi (sunucudaki `ComponentCatalog::fold` ile aynı kural): küçük harf, aksansız, harf/rakam dışı ayraç.
 * Sunucu `data-sg-item` değerini zaten bu biçimde yazar; yalnız yazılan metin burada çevrilir.
 */
function foldSearch(text, locale) {
    return text
        .toLocaleLowerCase(locale)
        .replace(/ı/g, 'i')
        .replace(/ß/g, 'ss')
        .normalize('NFD')
        .replace(/\p{M}/gu, '')
        .replace(/[^a-z0-9]+/g, ' ')
        .trim();
}

/** Bileşen dizinini yazarken süzer; sayacı, grupları ve boş durumu günceller; adrese `?q=` yazar. */
function bindCatalogSearch() {
    const form = document.querySelector('[data-sg-search]');
    const input = form?.querySelector('input[type="search"]');
    const items = [...document.querySelectorAll('[data-sg-item]')];

    if (!input || items.length === 0) {
        return;
    }

    const counter = document.querySelector('[data-sg-count]');
    const empty = document.querySelector('[data-sg-empty]');
    const groups = [...document.querySelectorAll('[data-sg-group]')];
    const locale = document.documentElement.lang;
    const plural = new Intl.PluralRules(locale);
    let announce = 0;

    const filter = () => {
        const words = foldSearch(input.value, locale).split(' ').filter(Boolean);
        let visible = 0;

        items.forEach((item) => {
            item.hidden = !words.every((word) => item.dataset.sgItem.includes(word));
            visible += item.hidden ? 0 : 1;
        });

        groups.forEach((group) => {
            group.hidden = !group.querySelector('[data-sg-item]:not([hidden])');
        });

        if (empty) {
            empty.hidden = visible > 0;
        }

        // Sayaç duyuru bölgesidir: her tuşta değil, yazma durunca bir kez güncellenir (ekran okuyucu gürültüsü olmasın).
        if (counter) {
            clearTimeout(announce);
            announce = setTimeout(() => {
                const template = plural.select(visible) === 'one' ? counter.dataset.templateOne : counter.dataset.templateOther;

                counter.textContent = template.replace('__count__', String(visible));
            }, 300);
        }

        const url = new URL(window.location.href);

        if (input.value.trim() === '') {
            url.searchParams.delete('q');
        } else {
            url.searchParams.set('q', input.value.trim());
        }

        history.replaceState(null, '', url);
    };

    input.addEventListener('input', filter);

    // `/` tuşu (bir yazı alanında değilken) aramaya odaklanır.
    document.addEventListener('keydown', (event) => {
        const typing = event.target.closest?.('input, textarea, select, [contenteditable]');

        if (event.key === '/' && !typing && !event.metaKey && !event.ctrlKey && !event.altKey) {
            event.preventDefault();
            input.focus();
        }
    });
}

/**
 * Örnek sahnelerdeki demo bağlantılar kataloğu terk etmez: hedefi olmayan `#parça` ve katalog dışı (`/contact` gibi) yollar
 * tıklanınca hiçbir şey yapmaz. Katalog içi (`/_design`) ve dış (`http`) adresler olduğu gibi çalışır.
 */
function bindDemoLinks() {
    document.addEventListener('click', (event) => {
        const link = event.target.closest?.('.sg-stage a[href], [data-sg-snippet] a[href]');

        if (!link || link.closest('[data-sg-real-links]')) {
            return;
        }

        const href = link.getAttribute('href');
        const dangling = href.startsWith('#') && href.length > 1 && !document.getElementById(href.slice(1));
        const foreign = href.startsWith('/') && !href.startsWith('/_design');

        if (href === '#' || dangling || foreign) {
            event.preventDefault();
        }
    });
}

/** Yazı tipleri yüklenince (satır yüksekliği/genişlik oturduktan sonra) ilk ölçümü yapar. */
function start() {
    bindToastButtons();
    bindDemoLinks();
    watchViewport();

    updateScaleProof();
    document.fonts?.ready.then(updateScaleProof);

    // Her bağlayıcı kendi hatasını yalıtır: biri düşerse sonrakiler çalışmaya devam eder.
    [bindCatalogSearch, bindStateMatrix].forEach((bind) => {
        try {
            Promise.resolve(bind()).catch(() => {});
        } catch {
            // Bu iyileştirme olmadan sayfa JS'siz haliyle tam kullanılır.
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
} else {
    start();
}
