/**
 * Hesap formlarının iyileştirmeleri (sayfalar betiksiz de tam çalışır).
 *
 * @param {import('alpinejs').Alpine} Alpine
 */
export default function register(Alpine) {
    /* Parola alanı: göster/gizle düğmesi ve büyük harf kilidi uyarısı. */
    Alpine.data('uiPassword', () => ({
        init() {
            const { input, toggle, caps } = this.$refs;

            toggle.hidden = false;
            toggle.addEventListener('click', () => {
                const reveal = input.type === 'password';

                input.type = reveal ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', String(reveal));
            });

            const warn = (event) => {
                if (typeof event.getModifierState !== 'function') return;

                const message = event.getModifierState('CapsLock') ? caps.dataset.message : '';

                if (caps.textContent !== message) caps.textContent = message;
            };

            input.addEventListener('keydown', warn);
            input.addEventListener('keyup', warn);
            input.addEventListener('blur', () => {
                caps.textContent = '';
            });
            // Gönderimden önce yeniden gizlenir: tarayıcı değeri parola olarak tanımayı sürdürür.
            input.form?.addEventListener('submit', () => {
                input.type = 'password';
                toggle.setAttribute('aria-pressed', 'false');
            });
        },
    }));

    /* Gönderim beklemesi: düğme meşgul görünür ve ikinci tıklama yeni istek açmaz; geri/ileri dönüşte kilit kalkar. */
    Alpine.data('uiSubmitLock', () => ({
        init() {
            const form = this.$el;
            const button = form.querySelector('button[type="submit"]');
            let sending = false;

            if (!button) return;

            form.addEventListener('submit', (event) => {
                if (sending) {
                    event.preventDefault();

                    return;
                }

                sending = true;
                button.classList.add('is-busy');
                button.setAttribute('aria-busy', 'true');
            });

            window.addEventListener('pageshow', (event) => {
                if (!event.persisted) return;

                sending = false;
                button.classList.remove('is-busy');
                button.removeAttribute('aria-busy');
            });
        },
    }));
}
