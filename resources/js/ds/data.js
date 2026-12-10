import releaseFocus from './release-focus.js';

/**
 * Veri bileşenleri için Alpine kayıtları (akordeon, sekmeler, uyarı, kod bloğu, içindekiler).
 * Bunların hepsi JS'siz de tam çalışır; buradaki kod yalnız erişilebilirlik ve kullanım iyileştirmesidir.
 * Alpine CSP derlemesi: satır içi ifade yok; bileşenler Alpine.data ile adlandırılıp kaydedilir.
 *
 * @param {import('alpinejs').Alpine} Alpine
 */
export default function register(Alpine) {
    /** Akordeon: başlıklar arasında Yukarı/Aşağı/Home/End ile gezinme (ARIA akordeon deseni). */
    Alpine.data('uiAccordion', () => ({
        init() {
            this.$root.addEventListener('keydown', (event) => this.navigate(event));
        },

        /** Yalnız bu akordeona ait (iç içe olanlar hariç) başlıkları verir. */
        triggers() {
            return [...this.$root.querySelectorAll('.ui-accordion-trigger')].filter((trigger) => trigger.closest('.ui-accordion') === this.$root);
        },

        navigate(event) {
            // Tarayıcı/sistem kısayolları (Alt+Ok = Geri/İleri, Ctrl+Ok ...) ele geçirilmez.
            if (event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey) {
                return;
            }

            const triggers = this.triggers();
            const index = triggers.indexOf(event.target);
            if (index === -1) {
                return;
            }

            const targets = {
                ArrowDown: triggers[(index + 1) % triggers.length],
                ArrowUp: triggers[(index - 1 + triggers.length) % triggers.length],
                Home: triggers[0],
                End: triggers[triggers.length - 1],
            };

            if (targets[event.key]) {
                event.preventDefault();
                targets[event.key].focus();
            }
        },
    }));

    /**
     * Sekmeler: radyo düğmeli JS'siz yapıyı ARIA sekme desenine yükseltir (tablist/tab/tabpanel, roving tabindex, ok tuşları).
     * Görünürlüğü yine CSS (:checked) yönetir; burada yalnız radyo durumu ile aria/hidden senkronlanır.
     */
    Alpine.data('uiTabs', () => ({
        radios: [],
        labels: [],
        tabs: [],
        panels: [],
        list: null,
        observer: null,

        init() {
            const list = this.$root.querySelector(':scope > .ui-tabs-list');
            if (!list) {
                return;
            }

            this.list = list;
            this.radios = [...list.querySelectorAll('.ui-tabs-radio')];
            this.labels = this.radios.map((radio) => list.querySelector(`label[for="${radio.id}"]`));
            // Sekme rolü <label> üzerinde geçersizdir (aria-allowed-role): etikete hiçbir rol verilmez; rol ve odak etiketin içindeki gövdeye verilir.
            this.tabs = this.labels.map((label) => label.querySelector('.ui-tabs-trigger-body'));
            this.panels = this.radios.map((radio) => document.getElementById(radio.dataset.panel));

            list.setAttribute('role', 'tablist');
            this.radios.forEach((radio, index) => {
                radio.tabIndex = -1;
                radio.setAttribute('aria-hidden', 'true');
                this.tabs[index].setAttribute('role', 'tab');
                this.tabs[index].setAttribute('aria-controls', radio.dataset.panel);
                this.panels[index].setAttribute('role', 'tabpanel');
                this.tabs[index].addEventListener('keydown', (event) => this.navigate(event, index));
                // Fare/dokunma etiketi tıklayınca odak gizli radyoya düşer: odak her zaman role="tab" gövdesine taşınır.
                // Zaten seçili sekmede `change` gelmez, etiketin varsayılan eylemi de odağı sonradan radyoya çeker: bu yüzden etiket
                // tıklaması burada karşılanır (varsayılan eylem iptal edilir; `select` radyoyu işaretler ve odağı gövdeye verir).
                this.labels[index].addEventListener('click', (event) => {
                    event.preventDefault();
                    if (!radio.disabled) {
                        this.select(index);
                    }
                });
                radio.addEventListener('change', () => this.select(index));
            });

            if (!this.radios.some((radio) => radio.checked)) {
                const first = this.radios.find((radio) => !radio.disabled);
                if (first) {
                    first.checked = true;
                }
            }

            this.sync(false);

            // Şerit taşarsa gizli sekmeler kenar solmasıyla belli edilir (kaydırma çubuğu gizli olduğundan).
            list.addEventListener('scroll', () => this.edges(), { passive: true });
            if ('ResizeObserver' in window) {
                this.observer = new ResizeObserver(() => this.edges());
                this.observer.observe(list);
            }
            this.edges();
        },

        destroy() {
            this.observer?.disconnect();
        },

        /** Şeridin hangi kenarında gizli sekme olduğunu `data-overflow` (start | end | both) ile yazar; CSS solmayı çizer. */
        edges() {
            const list = this.list;
            const max = list.scrollWidth - list.clientWidth;
            // RTL'de scrollLeft negatiftir; mutlak değer mantıksal başlangıçtan uzaklıktır.
            const offset = Math.abs(list.scrollLeft);
            const hasStart = max > 1 && offset > 1;
            const hasEnd = max > 1 && offset < max - 1;
            const value = hasStart && hasEnd ? 'both' : hasStart ? 'start' : hasEnd ? 'end' : null;

            if (value) {
                list.dataset.overflow = value;
            } else {
                delete list.dataset.overflow;
            }
        },

        /** Radyo durumunu aria-selected, roving tabindex ve panel `hidden` değerine yansıtır. */
        sync(reveal) {
            const selected = Math.max(0, this.radios.findIndex((radio) => radio.checked));

            this.radios.forEach((radio, index) => {
                const isSelected = index === selected;
                this.tabs[index].setAttribute('aria-selected', String(isSelected));
                this.tabs[index].tabIndex = isSelected ? 0 : -1;
                this.panels[index].hidden = !isSelected;
                // CSS yalnız ilk 8 sekmeyi radyo sırasından çözer; `data-selected` sekme sayısından bağımsız görünürlük verir.
                this.panels[index].toggleAttribute('data-selected', isSelected);
                this.focusablePanel(this.panels[index]);
            });

            if (reveal) {
                this.labels[selected].scrollIntoView({ block: 'nearest', inline: 'nearest' });
            }
        },

        /** İçeriği odaklanabilir bir öğeyle başlamayan panel Tab sırasındadır; başlayan panel fazladan durak üretmez. */
        focusablePanel(panel) {
            const first = [...panel.childNodes].find((node) => node.nodeType === Node.ELEMENT_NODE || node.textContent.trim() !== '');
            const startsFocusable = first?.nodeType === Node.ELEMENT_NODE && first.matches(':is(a[href], button, input:not([type="hidden"]), select, textarea, summary)');

            if (startsFocusable) {
                panel.removeAttribute('tabindex');
            } else {
                panel.setAttribute('tabindex', '0');
            }
        },

        select(index) {
            this.radios[index].checked = true;
            this.sync(true);
            this.tabs[index].focus();
        },

        navigate(event, index) {
            // Tarayıcı/sistem kısayolları (Alt+Ok = Geri/İleri, Ctrl+Ok ...) ele geçirilmez.
            if (event.altKey || event.ctrlKey || event.metaKey) {
                return;
            }

            // Devre dışı sekmeler atlanır; ok yönü yazı yönüne uyar (RTL'de ArrowRight geri gider).
            const enabled = this.radios.map((radio, position) => (radio.disabled ? -1 : position)).filter((position) => position !== -1);
            const at = enabled.indexOf(index);
            const rtl = getComputedStyle(this.list).direction === 'rtl';
            const next = enabled[(at + 1) % enabled.length];
            const previous = enabled[(at - 1 + enabled.length) % enabled.length];
            const targets = {
                [rtl ? 'ArrowLeft' : 'ArrowRight']: next,
                [rtl ? 'ArrowRight' : 'ArrowLeft']: previous,
                Home: enabled[0],
                End: enabled[enabled.length - 1],
                Enter: index,
                ' ': index,
            };

            if (event.key in targets) {
                event.preventDefault();
                this.select(targets[event.key]);
            }
        },
    }));

    /**
     * Gün izleyici: odaklanan listede ok/Home/End tuşları günleri gezer; etkin gün görünür satıra (canlı bölge) yazılır.
     * İşaretçi (fare, dokunma, kalem) konumu günlere x oranıyla eşlenir: 3px'lik çubuğa parmakla tek başına isabet edilemez, ama
     * parmak şerit üzerinde sürüklenerek okunur. Fare ayrılınca seçim silinir; dokunmada seçim bir sonraki dokunmaya/dışarıya kadar kalır.
     * JS yokken günler ekran okuyucu metniyle okunur.
     */
    Alpine.data('uiTracker', () => ({
        index: -1,

        days() {
            return [...this.$refs.list.children];
        },

        navigate(event) {
            if (event.altKey || event.ctrlKey || event.metaKey) {
                return;
            }

            const days = this.days();
            const last = days.length - 1;
            const rtl = getComputedStyle(this.$refs.list).direction === 'rtl';
            const backward = rtl ? 'ArrowRight' : 'ArrowLeft';
            const forward = rtl ? 'ArrowLeft' : 'ArrowRight';
            const current = this.index === -1 ? last + 1 : this.index;
            const targets = {
                [backward]: Math.max(0, current - 1),
                [forward]: this.index === -1 ? last : Math.min(last, current + 1),
                Home: 0,
                End: last,
            };

            if (event.key in targets) {
                event.preventDefault();
                this.show(targets[event.key]);
            }
        },

        point(event) {
            const days = this.days();
            const rect = this.$refs.list.getBoundingClientRect();
            if (rect.width === 0 || days.length === 0) {
                return;
            }

            const rtl = getComputedStyle(this.$refs.list).direction === 'rtl';
            const ratio = (event.clientX - rect.left) / rect.width;
            const index = Math.min(days.length - 1, Math.max(0, Math.floor((rtl ? 1 - ratio : ratio) * days.length)));

            if (index !== this.index) {
                this.show(index);
            }
        },

        /** Yalnız fare şeritten ayrılınca seçimi siler; dokunmada parmak kalkınca okuma görünür kalır. */
        leave(event) {
            if (event.pointerType === 'mouse') {
                this.clear();
            }
        },

        show(index) {
            const days = this.days();

            days[this.index]?.removeAttribute('data-active');
            this.index = index;
            days[index].setAttribute('data-active', '');
            this.$refs.readout.textContent = days[index].textContent.trim();
        },

        clear() {
            if (document.activeElement === this.$refs.list) {
                return;
            }

            this.days()[this.index]?.removeAttribute('data-active');
            this.index = -1;
            this.$refs.readout.textContent = '';
        },
    }));

    /**
     * Tablo kapsayıcısı: yalnız taşma varsa klavye ile odaklanabilir (tabindex=0). `stack` kipi dar ekranda kart olarak dizildiği için
     * orada hiç odak durağı yoktur; geniş ekranda tablo gibi çizilir ve taşarsa aynı kural geçerlidir (WCAG 2.1.1).
     * Tüm tablolar tek paylaşılan ResizeObserver ile izlenir (sayfada onlarca tablo olabilir); yazı tipi yüklenince yeniden ölçülür.
     */
    const tableOwners = new WeakMap();
    const stackQuery = window.matchMedia('(width < 40rem)');
    let tableObserver = null;

    /**
     * `stack` kipinde etiketsiz hücreye (sunucu `label` yazmadıysa) sütun başlığının metnini verir; sütun sayısı eşleşmeyen
     * (birleştirilmiş hücreli) satırlar atlanır. Sunucu tarafı `label` yine de önerilir (JS'siz stack kipi etiket gösterebilsin).
     */
    const labelCells = (root) => {
        if (root.dataset.responsive !== 'stack') {
            return;
        }

        const headings = [...root.querySelectorAll('thead th')].map((th) => {
            const copy = th.cloneNode(true);
            copy.querySelectorAll('.ui-sr-only, svg').forEach((node) => node.remove());

            return copy.textContent.trim();
        });

        root.querySelectorAll('tbody tr, tfoot tr').forEach((row) => {
            if (row.children.length !== headings.length) {
                return;
            }

            [...row.children].forEach((cell, index) => {
                if (!cell.dataset.label && headings[index] !== '') {
                    cell.dataset.label = headings[index];
                }
            });
        });
    };

    // Sunucunun yazdığı bölge adı: odaklanamayan (taşmayan) tabloda fazladan landmark olmasın diye taşma yokken kaldırılır, taşınca geri gelir.
    const regionOf = new WeakMap();

    const refreshTable = (root) => {
        const collapsed = root.dataset.responsive === 'stack' && stackQuery.matches;
        const scrollable = !collapsed && (root.scrollWidth > root.clientWidth || root.scrollHeight > root.clientHeight);

        if (!regionOf.has(root)) {
            regionOf.set(root, { role: root.getAttribute('role'), label: root.getAttribute('aria-label') });
        }

        const region = regionOf.get(root);
        const apply = (name, value) => (value === null ? root.removeAttribute(name) : root.setAttribute(name, value));

        if (scrollable) {
            root.setAttribute('tabindex', '0');
            apply('role', region.role);
            apply('aria-label', region.label);
        } else {
            root.removeAttribute('tabindex');
            // `group` (stack) ve adlandırılmış `region` yalnız kaydırılabilirken anlamlıdır.
            if (region.role === 'region') {
                root.removeAttribute('role');
                root.removeAttribute('aria-label');
            }
        }
    };

    Alpine.data('uiTableScroll', () => ({
        init() {
            const root = this.$root;

            labelCells(root);
            refreshTable(root);
            document.fonts?.ready.then(() => refreshTable(root));

            if ('ResizeObserver' in window) {
                tableObserver ??= new ResizeObserver((entries) => entries.forEach((entry) => {
                    const owner = tableOwners.get(entry.target);
                    if (owner) {
                        refreshTable(owner);
                    }
                }));

                [root, root.querySelector('.ui-table-grid')].filter(Boolean).forEach((target) => {
                    tableOwners.set(target, root);
                    tableObserver.observe(target);
                });
            }
        },

        destroy() {
            const root = this.$root;

            [root, root.querySelector('.ui-table-grid')].filter(Boolean).forEach((target) => {
                tableObserver?.unobserve(target);
                tableOwners.delete(target);
            });
        },
    }));

    /** Kapatılabilir uyarı: kapatma düğmesi JS yokken gizlidir (uyarı kalıcıdır); JS gelince görünür ve uyarıyı kaldırır. */
    Alpine.data('uiDismissible', () => ({
        init() {
            this.$refs.close.hidden = false;
        },

        dismiss() {
            const root = this.$root;

            // Odaklı düğme silinince odak <body>'ye düşmesin (WCAG 2.4.3): önce komşuya/kapsayıcıya taşınır.
            releaseFocus(root);
            root.remove();
        },
    }));

    /**
     * Kod bloğu: kopyala düğmesi yalnız Pano API'si varken (güvenli bağlamda) görünür.
     * Sonuç (kopyalandı / kopyalanamadı) kısa süre hem simge hem canlı bölge metniyle bildirilir.
     */
    Alpine.data('uiCopy', () => ({
        copied: false,
        failed: false,
        label: '',
        timer: null,

        init() {
            this.label = this.$root.dataset.labelCopy;
            this.$refs.button.hidden = !navigator.clipboard;
        },

        async copy() {
            try {
                await navigator.clipboard.writeText(this.$refs.code.textContent);
                this.report(true);
            } catch {
                // İzin yok ya da belge odakta değil: sessiz kalmak yerine hata durumu bildirilir.
                this.report(false);
            }
        },

        /** Sonucu gösterir ve 2 sn sonra düğmeyi ilk haline döndürür. */
        report(succeeded) {
            this.copied = succeeded;
            this.failed = !succeeded;
            this.label = succeeded ? this.$root.dataset.labelCopied : this.$root.dataset.labelFailed;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                this.copied = false;
                this.failed = false;
                this.label = this.$root.dataset.labelCopy;
            }, 2000);
        },

        destroy() {
            clearTimeout(this.timer);
        },
    }));

    /** İçindekiler: ekranda görünen bölümün bağlantısını aria-current="location" ile işaretler (IntersectionObserver). */
    Alpine.data('uiToc', () => ({
        observer: null,
        wide: null,
        onWideChange: null,

        init() {
            // Açılır içindekiler dar yerleşimde kapalı (sunucu hâli), geniş yerleşimde açıktır. Geniş yerleşimdeki ilk boyama CSS ile
            // zaten açık çizilir; burada yalnız `open` niteliği aynı görünüme getirilir ve yönetim kullanıcıya geçer.
            const details = this.$root.querySelector(':scope > details');

            if (details) {
                const wide = window.matchMedia('(width >= 64rem)');

                this.wide = wide;

                // Dar yerleşimde betikten önce açılmış liste kapatılmaz.
                if (wide.matches) {
                    details.open = true;
                }

                this.$root.setAttribute('data-ready', '');
                // Geniş yerleşime geçişte açılır; dar yerleşime dönüşte kullanıcının seçimi (açık/kapalı) ezilmez.
                this.onWideChange = (event) => {
                    if (event.matches) {
                        details.open = true;
                    }
                };
                wide.addEventListener('change', this.onWideChange);
            }

            if (!('IntersectionObserver' in window)) {
                return;
            }

            const links = [...this.$root.querySelectorAll('.ui-toc-link')];
            const sections = new Map();
            links.forEach((link) => {
                let id = link.hash.slice(1);

                try {
                    id = decodeURIComponent(id);
                } catch {
                    // Bozuk kaçışlı bağlantı başlatmayı durdurmaz: ham değerle aranır, bulunamazsa atlanır.
                }

                const section = document.getElementById(id);
                if (section) {
                    sections.set(section, link);
                }
            });

            if (sections.size === 0) {
                return;
            }

            const visible = new Set();
            this.observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => (entry.isIntersecting ? visible.add(entry.target) : visible.delete(entry.target)));

                const current = [...sections.keys()].find((section) => visible.has(section));
                if (current) {
                    links.forEach((link) => link.removeAttribute('aria-current'));
                    sections.get(current).setAttribute('aria-current', 'location');
                }
            }, { rootMargin: `-${this.headerOffset()}px 0px -70% 0px` });

            sections.forEach((link, section) => this.observer.observe(section));
        },

        /** Yapışkan üst çubuğun yüksekliği (px): altında kalan bölüm "görünür" sayılmaz. */
        headerOffset() {
            const root = document.documentElement;
            const height = getComputedStyle(root).getPropertyValue('--header-height').trim();
            const value = parseFloat(height) || 0;

            return height.endsWith('rem') ? value * (parseFloat(getComputedStyle(root).fontSize) || 16) : value;
        },

        destroy() {
            this.observer?.disconnect();

            if (this.wide && this.onWideChange) {
                this.wide.removeEventListener('change', this.onWideChange);
            }
        },
    }));
}
