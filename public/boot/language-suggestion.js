/*
 * Dil önerisi bandını ilk boyamadan ÖNCE gösterir (düzen kayması olmaz). Bandın hemen ardından, ertelemesiz yüklenen klasik
 * betiktir: arkasındaki sayfa henüz çizilmediğinden bant sonradan belirip içeriği itmez. Sunucu HTML'i herkese aynıdır (sayfa
 * önbelleği çerezden etkilenmez); tercih çerezi yalnız tarayıcıda okunur. Yönlendirme yapmaz.
 */
(function (script) {
    try {
        var banner = script.previousElementSibling;
        var prefix = encodeURIComponent(banner.dataset.cookie) + '=';
        var entry = document.cookie.split('; ').find(function (part) {
            return part.indexOf(prefix) === 0;
        });
        var preferred = entry ? decodeURIComponent(entry.slice(prefix.length)) : null;
        var items = banner.querySelectorAll('[data-locale]');

        for (var index = 0; index < items.length; index += 1) {
            if (items[index].dataset.locale === preferred && preferred !== banner.dataset.default) {
                items[index].hidden = false;
                banner.hidden = false;
            }
        }
    } catch (error) {
        // Çerez okunamazsa öneri gösterilmez; sayfa değişmez.
    }
})(document.currentScript);
