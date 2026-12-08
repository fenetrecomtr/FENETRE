/*
 * Sistem yüzeylerinin (statik bakım sayfası, çevrimdışı sayfa) dil seçici: tek, bağımsız ve satır içi olmayan betik.
 * Sayfa her dilin bloğunu (`[data-locale]`) taşır; JS yoksa sunucunun bıraktığı görünüm (varsayılan dil ya da hepsi) kalır.
 * Dil sırası: adres öneki, site dil tercihi (çerez), tarayıcı dili, varsayılan dil (`<html lang>`); yalnız o blok görünür.
 */
(function () {
    'use strict';

    var sections = Array.prototype.slice.call(document.querySelectorAll('[data-locale]'));

    if (sections.length < 2) {
        return;
    }

    var available = sections.map(function (section) { return section.getAttribute('data-locale'); });
    var holder = document.querySelector('[data-language-cookie]');

    /* Listedeki ilk desteklenen dil (etiketin dil kodu); yoksa undefined. */
    function firstSupported(tags) {
        return tags.map(function (tag) {
            return String(tag).slice(0, 2).toLowerCase();
        }).filter(function (code) {
            return available.indexOf(code) !== -1;
        })[0];
    }

    /* Adresin dil öneki (`/en/...`): sayfa istenen adreste gösterildiği için ziyaretçinin açtığı dil budur. */
    function fromPath() {
        var segment = window.location.pathname.split('/')[1] || '';

        return segment.length === 2 ? firstSupported([segment]) : undefined;
    }

    /* Sitede daha önce seçilen dil (dil değiştiricinin yazdığı tercih çerezi; adı sunucudan gelir). */
    function fromPreference() {
        if (!holder) {
            return undefined;
        }

        var prefix = holder.getAttribute('data-language-cookie') + '=';
        var entry = document.cookie.split('; ').filter(function (item) { return item.indexOf(prefix) === 0; })[0];

        return entry ? firstSupported([entry.slice(prefix.length)]) : undefined;
    }

    /* Sıra: adres öneki, site dil tercihi, tarayıcı dili, belgenin dili. */
    var preferred = fromPath()
        || fromPreference()
        || firstSupported(navigator.languages || [navigator.language || ''])
        || document.documentElement.getAttribute('lang')
        || available[0];

    sections.forEach(function (section) {
        var active = section.getAttribute('data-locale') === preferred;

        section.hidden = !active;

        if (active) {
            document.documentElement.setAttribute('lang', preferred);

            if (section.getAttribute('data-title')) {
                document.title = section.getAttribute('data-title');
            }
        }
    });

    // Bağlantı geri gelince çevrimdışı sayfa kendini yeniler (statik bakım sayfasında `data-reload-online` yoktur).
    if (document.querySelector('[data-reload-online]')) {
        window.addEventListener('online', function () { window.location.reload(); });
    }
})();
