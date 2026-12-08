/**
 * Odaklanabilir öğe seçimi için tek kaynak: gezinme, odak bırakma ve ipucu bileşenleri aynı seçiciyi ve aynı "görünür" tanımını
 * kullanır; böylece hangi öğenin klavyeyle ulaşılabilir sayıldığı yalnız bu dosyada belirlenir.
 */

/** Klavyeyle odaklanabilir öğeler: devre dışı olanlar ve `tabindex="-1"` (yalnız programatik odak) hariç. */
export const FOCUSABLE = 'a[href], button:not([disabled]), summary, input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

/** Öğe ekranda işleniyor mu? (`display: none`, `hidden` ve kapalı <details> içindekiler hayır.) */
export const isVisible = (element) => element.isConnected && element.getClientRects().length > 0
    && (element.checkVisibility?.({ visibilityProperty: true }) ?? getComputedStyle(element).visibility !== 'hidden');

/**
 * Ekranda gerçekten görünen (işlenen) odaklanabilir öğeler; `hidden` ve kapalı <details> içindekiler dışarıda kalır.
 *
 * @param {ParentNode} scope Aramanın yapılacağı kapsayıcı.
 * @returns {HTMLElement[]}
 */
export const visibleFocusables = (scope) => [...scope.querySelectorAll(FOCUSABLE)].filter(isVisible);
