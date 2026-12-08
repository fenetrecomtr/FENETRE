/**
 * Müşteri alanı iyileştirmesi (yalnız JS varken yüklenir; tüm sayfalar JS'siz de tam çalışır).
 *
 *  1. Onay isteyen eylemler: JS'siz <details> yedeği gizlenir, `ui.alert-dialog` tetikleyicisi görünür olur.
 *  2. Form gönderiminde düğme kilitlenir (çift tıklamayla çift işlem/ödeme oturumu açılmaz); geri/ileri önbelleğinden
 *     dönülürse düğme yeniden kullanılabilir olur.
 */
const revealScriptedConfirmations = () => {
    document.querySelectorAll('[data-account-js]').forEach((element) => element.removeAttribute('hidden'));
    document.querySelectorAll('[data-account-fallback]').forEach((element) => element.setAttribute('hidden', ''));
};

/** Formun kendi düğmeleri ve `form="<id>"` ile dışarıdan bağlanan düğmeler (onay penceresinin onay düğmesi). */
const submitButtons = (form) => [
    ...form.querySelectorAll('button[type="submit"]'),
    ...(form.id ? document.querySelectorAll(`button[type="submit"][form="${form.id}"]`) : []),
];

const lockOnSubmit = (form) => {
    form.addEventListener('submit', () => {
        submitButtons(form).forEach((button) => {
            // Tarayıcı gönderimi başlatmadan önce devre dışı bırakmak düğmenin değerini formdan düşürür: bir sonraki
            // olay turunda kilitlenir.
            setTimeout(() => {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
            }, 0);
        });
    });
};

const unlockRestoredForms = (event) => {
    if (!event.persisted) return;

    document.querySelectorAll('form[data-account-form]').forEach((form) => {
        submitButtons(form).forEach((button) => {
            button.disabled = false;
            button.removeAttribute('aria-busy');
        });
    });
};

revealScriptedConfirmations();
document.querySelectorAll('form[data-account-form]').forEach(lockOnSubmit);
window.addEventListener('pageshow', unlockRestoredForms);
