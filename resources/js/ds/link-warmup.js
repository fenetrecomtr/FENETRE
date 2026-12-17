/**
 * Bağlantı ısıtma: kendi ön çizimi olmayan tarayıcılarda (Safari, Firefox) sonraki sayfayı önceden yükler.
 *
 * Kurallar tek kaynaktan gelir: sayfadaki `<script type="speculationrules">` gövdesi (`App\Site\Settings\SpeculationRules`) okunur;
 * dışlanan yollar (`href_matches`) ve seçiciler (`selector_matches`) aynen uygulanır. Betik yoksa (panelde kapalı) hiçbir şey yapmaz.
 * Ön çizim yapan tarayıcıda (Chrome, Edge: `document.prerendering` vardır) çekilir; kuralları tarayıcı uygular. Algılama kural
 * desteğine (`HTMLScriptElement.supports`) bakmaz: Safari desteği bildirir ama ön çizim kuralını uygulamaz.
 *
 * Isıtma: fare bağlantı üzerinde kısa bir süre durunca ya da parmak bağlantıya değince sayfa `fetch` ile istenir. Sayfa yanıtı
 * paylaşılabilir önbellek başlığı taşır (`Cache-Control: public, max-age`); tıklamada tarayıcı HTML'i ağa gitmeden önbellekten açar.
 * Yanıt `Vary: Accept` taşıdığı için istek, tarayıcının sayfa açarken gönderdiği `Accept` başlığıyla yapılır (önbellek eşleşsin).
 * Veri tasarrufu açıksa ısıtma yapılmaz; her adres sayfa başına bir kez istenir.
 */

/** Safari ve Firefox'un sayfa açarken gönderdiği `Accept` başlığı (yanıtın `Vary: Accept` anahtarıyla eşleşir). */
const NAVIGATION_ACCEPT = 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8';

/** Farenin bağlantıdan geçip gitmesiyle ısıtma yapılmasın diye kısa bekleme (ms). */
const HOVER_DELAY = 65;

/**
 * Speculation Rules `href_matches` kalıbını düzenli ifadeye çevirir: `*` her şey, `:ad(a|b)` seçeneklerden biri, gerisi harfiyen.
 *
 * @param {string} pattern
 * @returns {RegExp}
 */
const patternToRegExp = (pattern) => {
    let source = '';

    for (let index = 0; index < pattern.length; index++) {
        const char = pattern[index];

        if (char === '*') {
            source += '.*';
            continue;
        }

        if (char === ':') {
            const group = pattern.slice(index).match(/^:[A-Za-z_]\w*\(([^)]*)\)/);

            if (group) {
                source += `(?:${group[1]})`;
                index += group[0].length - 1;
                continue;
            }
        }

        source += char.replace(/[.+?^${}()|[\]\\]/g, '\\$&');
    }

    return new RegExp(`^${source}$`);
};

/**
 * Sayfadaki kural betiğinden ilk kuralı okur; betik yoksa ya da okunamıyorsa null.
 *
 * @returns {{ excluded: RegExp[], excludedSelector: string } | null}
 */
const readRule = () => {
    const script = document.querySelector('script[type="speculationrules"]');

    if (!script) {
        return null;
    }

    try {
        const rules = JSON.parse(script.textContent);
        const rule = (rules.prerender ?? rules.prefetch ?? [])[0];
        const conditions = rule?.where?.and ?? [];

        return {
            excluded: conditions.flatMap((condition) => condition.not?.href_matches ?? []).map(patternToRegExp),
            excludedSelector: conditions.map((condition) => condition.not?.selector_matches).filter(Boolean).join(', '),
        };
    } catch {
        return null;
    }
};

export default function startLinkWarmup() {
    if ('prerendering' in document) {
        return;
    }

    if (navigator.connection?.saveData) {
        return;
    }

    const rule = readRule();

    if (!rule) {
        return;
    }

    const warmed = new Set([location.pathname]);
    let pending = null;

    /** Isıtılabilir bağlantının yolu; aynı köken değilse, sorgu taşıyorsa ya da kurallarca dışlanmışsa null. */
    const pathOf = (target) => {
        const anchor = target instanceof Element ? target.closest('a[href]') : null;

        if (!(anchor instanceof HTMLAnchorElement) || (rule.excludedSelector && anchor.matches(rule.excludedSelector))) {
            return null;
        }

        const url = new URL(anchor.href, location.href);

        if (url.origin !== location.origin || url.search !== '' || rule.excluded.some((pattern) => pattern.test(url.pathname))) {
            return null;
        }

        return url.pathname;
    };

    const warm = (path) => {
        if (warmed.has(path)) {
            return;
        }

        warmed.add(path);

        fetch(path, { credentials: 'same-origin', headers: { Accept: NAVIGATION_ACCEPT }, priority: 'low' }).catch(() => warmed.delete(path));
    };

    document.addEventListener('pointerover', (event) => {
        if (event.pointerType !== 'mouse') {
            return;
        }

        const path = pathOf(event.target);

        clearTimeout(pending);

        if (path) {
            pending = setTimeout(() => warm(path), HOVER_DELAY);
        }
    }, { passive: true });

    document.addEventListener('touchstart', (event) => {
        const path = pathOf(event.target);

        if (path) {
            warm(path);
        }
    }, { passive: true });

    // Klavyeyle gezinen ziyaretçi: odaklanan bağlantı da ısıtılır.
    document.addEventListener('focusin', (event) => {
        const path = pathOf(event.target);

        if (path) {
            warm(path);
        }
    });
}
