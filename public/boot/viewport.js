/*
 * Görünüm alanı (viewport) etiketine `interactive-widget=resizes-content` ekler: ekran klavyesi açılınca yerleşim görünümü küçülür,
 * alt çekmece ve pencere eylemleri klavyenin altında kalmaz. Anahtarı Chromium ve Firefox tanır; WebKit (Safari ve iOS'taki tüm
 * tarayıcılar) tanımaz ve konsola hata yazar, bu yüzden yalnız tanıyan tarayıcılarda eklenir.
 * Karar tarayıcıda verilir: sunucu HTML'i herkese aynıdır, bu yüzden sayfa önbelleği User-Agent'a göre bölünmez.
 */
(function () {
    try {
        var agent = navigator.userAgent;
        var knowsKey = /(Chrome|Chromium|Edg|OPR|Firefox)\//.test(agent) && !/iPhone|iPad|iPod/.test(agent);
        var meta = document.querySelector('meta[name="viewport"]');

        if (knowsKey && meta && meta.content.indexOf('interactive-widget') === -1) {
            meta.content += ', interactive-widget=resizes-content';
        }
    } catch (error) {
        // Etiket güncellenemezse varsayılan görünüm alanı davranışı sürer; sayfa değişmez.
    }
})();
