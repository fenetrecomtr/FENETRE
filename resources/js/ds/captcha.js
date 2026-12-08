/**
 * Bot doğrulama bileşeninin (`x-ui.captcha`) ortak betik yardımcıları: sağlayıcı betiği yüklenemediğinde (içerik engelleyici, ağ)
 * sunucunun dile uygun basıp gizlediği ileti açılır. Otomatik kip bu modülle, açık (Livewire) kip `site-support.js` ile çalışır.
 */

/** Kutunun ait olduğu bileşendeki "yüklenemedi" iletisini açar. */
export const revealCaptchaError = (box) => {
    const message = box.closest('.ui-captcha')?.querySelector('[data-captcha-error]');

    if (message) {
        message.hidden = false;
    }
};

/** Otomatik kip: sayfa tamamen yüklendiğinde (eşzamansız betikler dahil) sağlayıcı nesnesi yoksa ileti gösterilir. */
export const watchAutoCaptcha = (root) => {
    const check = () => {
        if (!window.turnstile) {
            revealCaptchaError(root);
        }
    };

    if (document.readyState === 'complete') {
        check();
    } else {
        window.addEventListener('load', check, { once: true });
    }
};
