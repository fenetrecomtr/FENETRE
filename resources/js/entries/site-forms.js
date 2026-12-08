/**
 * Site formları iyileştirmesi (yalnız JS varken yüklenir; form JS'siz de tam çalışır).
 *
 * Genel site çerezsiz ve sayfa önbellekli olduğundan sayfadaki belirteç alanı boştur. Bu betik:
 *  1. İlk etkileşimde (odak/dokunma) sunucudan taze, tek kullanımlık belirteç alır;
 *  2. Gönderimde belirteç yoksa, eskimişse ya da henüz "çok genç" ise (sunucu insan olamayacak kadar hızlı gönderimi
 *     reddeder) önce belirteci tazeler, gerekirse bekler, sonra gönderir;
 *  3. Çift tıklamayla çift gönderimi engeller (tek kullanımlık belirteç ikinci gönderimi reddederdi);
 *  4. Alan hatası olmayan dönüşte (tekrar gönderin) yeniden çizilen formdaki iletiye odaklanır.
 * Ağ hatasında form yine de gönderilir: sunucu tarafı akış belirteci yeniden verir.
 */
const FORM_SELECTOR = 'form[data-site-form]';

/** Sunucunun en az beklediği belirteç yaşı (ms) + pay; sunucu 2 sn ister. */
const MIN_TOKEN_AGE = 2200;

/** Taze belirteç 30 dk geçerlidir; 25 dk sonra yenilenir. */
const MAX_TOKEN_AGE = 25 * 60 * 1000;

/** Belirteç alındığı an, form başına (WeakMap: form kaldırılırsa kendiliğinden temizlenir). */
const issuedAt = new WeakMap();

const tokenField = (form) => form.querySelector('input[name="form_token"]');

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/** Belirteç ucu bu sürede yanıtlamazsa vazgeçilir ve form yine gönderilir (ms). */
const TOKEN_TIMEOUT = 8000;

/** Yanıtı gelmeyen istek gönderimi sonsuza dek bekletmez (desteklemeyen tarayıcıda sınır uygulanmaz). */
const timeoutSignal = () => globalThis.AbortSignal?.timeout?.(TOKEN_TIMEOUT);

/** Taze belirteci alıp alana yazar; başarısızsa false. */
const refreshToken = async (form) => {
    try {
        const response = await fetch(form.dataset.tokenUrl, {
            headers: { Accept: 'application/json' },
            credentials: 'omit',
            cache: 'no-store',
            signal: timeoutSignal(),
        });

        if (!response.ok) return false;

        const { token } = await response.json();

        tokenField(form).value = token;
        issuedAt.set(form, Date.now());

        return true;
    } catch {
        return false;
    }
};

const tokenAge = (form) => (issuedAt.has(form) ? Date.now() - issuedAt.get(form) : null);

/** Gönderimden önce belirteci hazırlar; hazırlanamazsa false (form yine de gönderilir). */
const prepareToken = async (form) => {
    const age = tokenAge(form);

    if (age === null || age > MAX_TOKEN_AGE) {
        if (!(await refreshToken(form))) return false;
    }

    const remaining = MIN_TOKEN_AGE - tokenAge(form);

    if (remaining > 0) await wait(remaining);

    return true;
};

const lock = (form) => {
    const button = form.querySelector('button[type="submit"]');

    if (!button) return;

    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
};

const unlock = (form) => {
    const button = form.querySelector('button[type="submit"]');

    if (!button) return;

    button.disabled = false;
    button.removeAttribute('aria-busy');
};

const enhance = (form) => {
    // Sunucu yeniden çizimde taze belirteç koyduysa (hatalı gönderim) onu kullan.
    if (tokenField(form).value !== '') issuedAt.set(form, Date.now());

    const warm = () => {
        if (!issuedAt.has(form)) refreshToken(form);
    };

    form.addEventListener('focusin', warm, { once: true });
    form.addEventListener('pointerdown', warm, { once: true });

    let submitting = false;

    form.addEventListener('submit', async (event) => {
        if (submitting) {
            event.preventDefault();

            return;
        }

        submitting = true;
        event.preventDefault();
        lock(form);

        await prepareToken(form);

        // `form.submit()` yeni bir submit olayı üretmez; düğme kilitli olduğundan ikinci tıklama da ulaşamaz.
        form.submit();
    });

    // Geri/ileri önbelleğinden dönen sayfada form yeniden kullanılabilir olmalı.
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;

        submitting = false;
        unlock(form);
        issuedAt.delete(form);
        tokenField(form).value = '';
    });

    // Yalnız uyarı iletisiyle dönüldüyse (tekrar gönderin, bot doğrulaması) ileti okunur. Alan hatalarında odağı hata özeti
    // alır (`x-ui.error-summary`).
    form.querySelector('[data-form-notice]')?.focus({ preventScroll: false });
};

document.querySelectorAll(FORM_SELECTOR).forEach(enhance);
