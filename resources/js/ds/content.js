/** Eşleştirme için tek harf katlama: küçük harf, aksan atılır, noktasız ı → i; uzunluk korunur (vurgu aralıkları metne oturur). */
function foldChar(char) {
    const folded = char.toLocaleLowerCase().normalize('NFD')[0] ?? char;

    return folded === 'ı' ? 'i' : folded;
}

/** Metni eşleştirmeye hazırlar (harf harf; çıktı ile girdi aynı uzunluktadır). */
function fold(text) {
    let out = '';

    for (let index = 0; index < text.length; index += 1) {
        out += foldChar(text[index]);
    }

    return out;
}

/**
 * SSS canlı arama: yazdıkça sayfadaki soru ve cevapları süzer (tüm sözcükler geçmeli; harf büyüklüğü, aksan ve ı/i ayrımı yok sayılır),
 * eşleşmeyen soruyu, boşalan grubu ve grup çipini gizler, eşleşmeleri vurgular (CSS Highlight API; yoksa yalnız süzer),
 * sonuç sayısını ekran okuyucuya bildirir. JS yokken form site aramasına gider; JS varken sonuç varsa Enter sayfada kalır,
 * sonuç yoksa site aramasına geçer. Esc kutuyu temizler; `?q=` ile gelen sorgu başlangıçta uygulanır.
 *
 * @param {HTMLFormElement} form
 * @returns {() => void}
 */
function attachFaqSearch(form) {
    const input = form.querySelector('input[type="search"]');

    if (!input) {
        return () => {};
    }

    const status = document.querySelector('[data-faq-status]');
    const empty = document.querySelector('[data-faq-empty]');
    const sections = [...document.querySelectorAll('[data-section="faq-split"]')].map((section) => ({
        section,
        chip: document.querySelector(`.ui-faq-index a[href="#${CSS.escape(section.id)}"]`)?.closest('li') ?? null,
        items: [...section.querySelectorAll('.ui-accordion-item')].map((element) => ({
            element,
            text: fold(element.textContent ?? ''),
            initiallyOpen: element.open,
        })),
    }));
    const highlight = typeof CSS !== 'undefined' && 'highlights' in CSS && typeof Highlight !== 'undefined';
    let announceTimer = 0;
    let matches = 0;

    const terms = () => fold(input.value).split(/\s+/).filter(Boolean);

    const paint = (visible, words) => {
        if (!highlight) {
            return;
        }

        const ranges = [];

        visible.forEach((element) => {
            const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);

            for (let node = walker.nextNode(); node; node = walker.nextNode()) {
                const text = fold(node.data);

                words.forEach((word) => {
                    for (let at = text.indexOf(word); at !== -1; at = text.indexOf(word, at + word.length)) {
                        const range = new Range();

                        range.setStart(node, at);
                        range.setEnd(node, at + word.length);
                        ranges.push(range);
                    }
                });
            }
        });

        CSS.highlights.delete('faq-search');

        if (ranges.length > 0) {
            CSS.highlights.set('faq-search', new Highlight(...ranges));
        }
    };

    const announce = (count, active) => {
        if (!status) {
            return;
        }

        clearTimeout(announceTimer);
        announceTimer = setTimeout(() => {
            status.hidden = !active;
            status.textContent = !active ? '' : (count === 0 ? status.dataset.none : (count === 1 ? status.dataset.one : status.dataset.many.replace(':count', String(count))));
        }, 250);
    };

    const apply = () => {
        const words = terms();
        const active = words.length > 0;
        const visibleItems = [];

        matches = 0;

        sections.forEach((group) => {
            let shown = 0;

            group.items.forEach((item) => {
                const match = !active || words.every((word) => item.text.includes(word));

                item.element.hidden = !match;

                if (match) {
                    shown += 1;
                    visibleItems.push(item.element);
                }

                if (!active) {
                    item.element.open = item.initiallyOpen;
                }
            });

            group.section.hidden = shown === 0;

            if (group.chip) {
                group.chip.hidden = shown === 0;
            }

            matches += shown;
        });

        // Sorgu varken ilk eşleşme açılır: vurgulanan metin görünür olsun.
        if (active && visibleItems.length > 0) {
            visibleItems[0].open = true;
        }

        if (empty) {
            empty.hidden = !active || matches > 0;
        }

        paint(visibleItems, words);
        announce(matches, active);
    };

    const onInput = () => apply();
    const onKeydown = (event) => {
        if (event.key === 'Escape' && input.value !== '') {
            event.preventDefault();
            input.value = '';
            apply();
        }
    };
    // Sonuç varken gönderim sayfada kalır; sonuç yoksa form site aramasına gider.
    const onSubmit = (event) => {
        if (terms().length > 0 && matches > 0) {
            event.preventDefault();
        }
    };

    input.addEventListener('input', onInput);
    input.addEventListener('keydown', onKeydown);
    form.addEventListener('submit', onSubmit);

    const initial = new URLSearchParams(window.location.search).get('q');

    if (initial) {
        input.value = initial;
    }

    apply();

    return () => {
        input.removeEventListener('input', onInput);
        input.removeEventListener('keydown', onKeydown);
        form.removeEventListener('submit', onSubmit);
        clearTimeout(announceTimer);

        if (highlight) {
            CSS.highlights.delete('faq-search');
        }
    };
}

/**
 * İçerik sayfası (yasal sayfa vb.) için Alpine kayıtları.
 * Alpine CSP derlemesi: satır içi ifade yok; bileşenler Alpine.data ile adlandırılıp kaydedilir.
 *
 * @param {import('alpinejs').Alpine} Alpine
 */
export default function register(Alpine) {
    // SSS canlı arama (JS yokken form site aramasına gider).
    Alpine.data('faqSearch', () => ({
        dispose: null,
        init() {
            this.dispose = attachFaqSearch(this.$el);
        },
        destroy() {
            this.dispose?.();
        },
    }));

    /*
     * Yazdır düğmesi (yasal sayfa): tarayıcı yazdırma penceresini açar. Betik gerektirdiği için düğme JS yokken
     * gizlidir; JS gelince görünür olur.
     */
    Alpine.data('printTrigger', () => ({
        init() {
            this.$root.hidden = false;
        },

        print() {
            window.print();
        },
    }));
}
