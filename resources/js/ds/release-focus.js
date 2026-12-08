/**
 * Odak yönetimi yardımcısı: odağı taşıyan bir öğe DOM'dan silinecekse odak <body>'ye düşer ve klavye/ekran okuyucu
 * kullanıcısı yerini kaybeder (WCAG 2.4.3). Silmeden önce çağrılır; odak komşuya, o yoksa kapsayıcıya verilir.
 */

import { visibleFocusables } from './focusable.js';

/**
 * `element` odağı içeriyorsa odağı ondan çıkarır: önce belge sırasında kendisinden sonraki, yoksa sondaki odaklanabilir kardeş
 * (kapsayıcının içinde, `element` dışında); hiçbiri yoksa kapsayıcının kendisi programatik olarak odaklanır.
 *
 * @param {HTMLElement} element Silinecek öğe.
 */
export default function releaseFocus(element) {
    if (!element.contains(document.activeElement)) {
        return;
    }

    const scope = element.parentElement;
    if (!scope) {
        return;
    }

    const candidates = visibleFocusables(scope).filter((node) => !element.contains(node));
    const next = candidates.find((node) => element.compareDocumentPosition(node) & Node.DOCUMENT_POSITION_FOLLOWING);
    const target = next ?? candidates[candidates.length - 1];

    if (target) {
        target.focus({ preventScroll: true });
        return;
    }

    // Geçici odak hedefi: kapsayıcı yalnız bu odak için tabindex alır, odak çıkınca kaldırılır (sonraki Tab/tıklamada halka kalmaz).
    if (!scope.hasAttribute('tabindex')) {
        scope.setAttribute('tabindex', '-1');
        scope.addEventListener('blur', () => scope.removeAttribute('tabindex'), { once: true });
    }
    scope.focus({ preventScroll: true });
}
