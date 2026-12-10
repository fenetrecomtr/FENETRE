import registerForms from './forms.js';
import releaseFocus from './release-focus.js';

/**
 * Temel bileşenler için Alpine kayıtları (yalnız iyileştirme; bileşenler JS'siz de çalışır).
 * Alpine CSP derlemesi: satır içi ifade yok; bileşenler Alpine.data ile adlandırılıp kaydedilir.
 *
 * @param {import('alpinejs').Alpine} Alpine
 */
export default function register(Alpine) {
    registerForms(Alpine);

    /*
     * Meşgul düğme (`aria-busy="true"`: gönderim ya da Livewire isteği sürerken) `disabled` olmaz, böylece odak düşmez (WCAG 2.4.3);
     * ikinci tıklama ve Enter ile örtük gönderim (tarayıcı düğmeye sahte tıklama üretir) burada yutulur. Yakalama evresi: Livewire'dan önce çalışır.
     */
    document.addEventListener('click', (event) => {
        if (event.target.closest?.('.ui-button[aria-busy="true"]')) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    /*
     * Onay kutusu karışık durumu: `indeterminate` yalnız DOM özelliğidir, HTML niteliği yoktur;
     * sunucu `x-data="checkboxIndeterminate"` ekler, burada işaretlenir.
     */
    Alpine.data('checkboxIndeterminate', () => ({
        init() {
            this.$el.indeterminate = true;

            // Kullanıcı seçim yapınca karışık durum biter (tarayıcı da aynısını yapar; burada açıkça tutarlı bırakılır).
            this.$el.addEventListener('change', () => {
                this.$el.indeterminate = false;
            });
        },
    }));

    /*
     * Çok satırlı metin otomatik yükseklik: `field-sizing: content` destekleyen tarayıcılarda CSS yeter;
     * desteklemeyenlerde (eski Safari/Firefox) yükseklik girdiye göre hesaplanır; yazı, genişlik ve Livewire güncellemesi de ölçülür.
     * Üst sınır CSS'tedir (`max-height`); sınırdan sonra alan kendi içinde kayar.
     */
    Alpine.data('textareaAutosize', () => ({
        observer: null,
        release: null,

        init() {
            if (CSS.supports('field-sizing', 'content')) {
                return;
            }

            const area = this.$el;
            const fit = () => {
                area.style.setProperty('--ui-fit-height', 'auto');
                area.style.setProperty('--ui-fit-height', `${area.scrollHeight}px`);
            };

            area.addEventListener('input', fit);
            this.observer = new ResizeObserver(fit);
            this.observer.observe(area);
            // Livewire alanı sunucudan boşaltabilir: değer `input` olayı üretmeden değişir.
            this.release = window.Livewire?.hook('morphed', () => setTimeout(fit, 0)) ?? null;
            fit();
        },

        destroy() {
            this.observer?.disconnect();
            this.release?.();
        },
    }));

    /*
     * Sayı adımlayıcı (`x-ui.number-stepper`): `−` / `+` düğmeleri yerel `stepUp`/`stepDown` çağırır (min, max, step'e saygılı),
     * `input` + `change` olayı yayar (Livewire modeli güncellenir) ve sınırdaki düğmeyi devre dışı bırakır. JS'siz alan yerel sayı girdisidir.
     */
    Alpine.data('uiNumberStepper', () => ({
        input: null,
        release: null,

        init() {
            this.input = this.$el.querySelector('input');
            this.$refs.decrease.hidden = false;
            this.$refs.increase.hidden = false;
            this.input.addEventListener('input', () => this.sync());
            this.input.addEventListener('change', () => this.sync());
            // Livewire değeri ya da `disabled` durumunu sunucudan değiştirebilir (`input` olayı üretmeden): sınır durumu yeniden eşitlenir.
            this.release = window.Livewire?.hook('morphed', () => this.sync()) ?? null;
            this.sync();
        },

        destroy() {
            this.release?.();
        },

        /** Sınırdaki düğme `aria-disabled` olur (devre dışı değil: odaktayken odak düşmez). */
        sync() {
            const value = this.input.valueAsNumber;
            const atMin = this.input.min !== '' && value <= Number(this.input.min);
            const atMax = this.input.max !== '' && value >= Number(this.input.max);

            const mark = (button, off) => (off ? button.setAttribute('aria-disabled', 'true') : button.removeAttribute('aria-disabled'));

            mark(this.$refs.decrease, atMin || this.input.disabled);
            mark(this.$refs.increase, atMax || this.input.disabled);
        },

        step(direction, button) {
            if (button.getAttribute('aria-disabled') === 'true') {
                return;
            }

            if (Number.isNaN(this.input.valueAsNumber)) {
                this.input.value = this.input.min || '0';
            }

            direction > 0 ? this.input.stepUp() : this.input.stepDown();
            this.input.dispatchEvent(new Event('input', { bubbles: true }));
            this.input.dispatchEvent(new Event('change', { bubbles: true }));
        },

        decrease() {
            this.step(-1, this.$refs.decrease);
        },

        increase() {
            this.step(1, this.$refs.increase);
        },
    }));

    /*
     * Kaldırılabilir çip: kaldırma düğmesi öğeyi DOM'dan siler ve `chip-remove` olayını (detail.value) yayar;
     * olay üst öğelere kabarır, sunucu eşitlemesini dinleyen taraf yapar.
     */
    Alpine.data('chip', () => ({
        // Kaldırma düğmesi JS'siz ölü kalmasın diye `hidden` gelir; Alpine çalışınca görünür olur.
        init() {
            this.$refs.remove.hidden = false;
        },

        remove() {
            const root = this.$root;

            root.dispatchEvent(new CustomEvent('chip-remove', { bubbles: true, detail: { value: root.dataset.value ?? null } }));
            // Odaklı kaldırma düğmesi silinince odak <body>'ye düşmesin (WCAG 2.4.3): komşu çipe/kapsayıcıya taşınır.
            releaseFocus(root);
            root.remove();
        },
    }));

    /*
     * Açma/kapama çipi (`aria-pressed` düğmesi): tıklamada durumu çevirir ve `chip-toggle` olayını (detail.value, detail.pressed) yayar;
     * olay üst öğelere kabarır, süzgeci/sunucu eşitlemesini dinleyen taraf yapar.
     */
    Alpine.data('chipToggle', () => ({
        toggle() {
            const root = this.$root;
            const pressed = root.getAttribute('aria-pressed') !== 'true';

            root.setAttribute('aria-pressed', String(pressed));
            root.dispatchEvent(new CustomEvent('chip-toggle', { bubbles: true, detail: { value: root.dataset.value ?? null, pressed } }));
        },
    }));
}
