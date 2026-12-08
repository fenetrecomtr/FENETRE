/**
 * Televizyon (10-foot) için uzamsal gezinme: uzaktan kumandanın yön tuşlarıyla odağı en yakın öğeye taşır.
 * Yalnızca TV kipinde yüklenir. Enter = tıklama; Geri tuşu = history.back().
 *
 * Tarayıcıda yerel spatial-navigation yoktur: odaktaki öğenin merkezinden ilgili yönde, koni içindeki en yakın
 * odaklanabilir öğe seçilir. Açık bir pencere/menü içindeyken odak o kapsayıcıdan çıkarılmaz.
 */

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"]), summary';
const CONTAINER = '[aria-modal="true"], [role="dialog"], [role="menu"], [x-trap]';
const BACK_KEYS = new Set([10009, 461]); // Tizen, webOS.
const DIRECTIONS = {
    ArrowRight: [1, 0],
    ArrowLeft: [-1, 0],
    ArrowDown: [0, 1],
    ArrowUp: [0, -1],
};

/** Öğe görünür ve ekranda mı? */
function isVisible(node) {
    const rect = node.getBoundingClientRect();

    return rect.width > 0 && rect.height > 0 && getComputedStyle(node).visibility !== 'hidden';
}

function center(rect) {
    return { x: rect.left + rect.width / 2, y: rect.top + rect.height / 2 };
}

/** Yönde en iyi adayı bulur: yön eksenindeki ilerleme küçük, yanal sapma az olan kazanır. */
function findNext(current, direction) {
    const scope = current.closest(CONTAINER) ?? document;
    const from = center(current.getBoundingClientRect());
    const [dx, dy] = direction;
    let best = null;
    let bestScore = Infinity;

    for (const candidate of scope.querySelectorAll(FOCUSABLE)) {
        if (candidate === current || !isVisible(candidate)) {
            continue;
        }

        const to = center(candidate.getBoundingClientRect());
        const forward = (to.x - from.x) * dx + (to.y - from.y) * dy;
        const lateral = Math.abs((to.x - from.x) * dy) + Math.abs((to.y - from.y) * dx);

        // Koni filtresi: yanal sapma ilerlemeyi aşmamalı.
        if (forward <= 0 || lateral > forward * 2) {
            continue;
        }

        const score = forward + lateral * 2;

        if (score < bestScore) {
            bestScore = score;
            best = candidate;
        }
    }

    return best;
}

function isTextField(node) {
    return node.matches?.('input:not([type="checkbox"]):not([type="radio"]):not([type="button"]):not([type="submit"]), textarea, [contenteditable="true"]');
}

export function enableTvNavigation() {
    document.addEventListener('keydown', (event) => {
        const active = document.activeElement;

        if (BACK_KEYS.has(event.keyCode)) {
            event.preventDefault();
            window.history.back();

            return;
        }

        const direction = DIRECTIONS[event.key];

        // Metin alanında sol/sağ imleç içindir; yukarı/aşağı gezinmeye izin verilir.
        if (!direction || (isTextField(active) && direction[0] !== 0)) {
            return;
        }

        const next = active && active !== document.body ? findNext(active, direction) : document.querySelector(FOCUSABLE);

        if (next) {
            event.preventDefault();
            next.focus({ preventScroll: false });
            next.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        }
    });

    // Enter bağlantı/düğmede zaten tıklama üretir; rol=button öğeleri için açıkça tamamlanır.
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && document.activeElement?.matches('[role="button"]:not(button)')) {
            document.activeElement.click();
        }
    });
}
