/**
 * Destek portalı iyileştirmesi: Livewire formlarının hazır olma ve istek hatası davranışı ile Cloudflare Turnstile bileşeni.
 *
 * Sayfa JS'siz de okunur; JS kapalıyken formlar düz POST ile gönderilir (bot doğrulaması açıkken `<noscript>` e-posta yolunu gösterir).
 *  1. Hazır olma: gönder düğmeleri sunucudan kapalı gelir (betik yüklenmeden düz POST gönderilemez) ve Livewire hazır olunca
 *     açılır; gecikir (stil, `site-support.css`) ya da yüklenemezse (bu dosya) formdaki satır içi not görünür. Hazır olmadan
 *     yazılanlar kaybolmaz.
 *  2. İstek hataları (ağ, 419, 429, sunucu): Livewire'ın İngilizce onay kutusu ve hata penceresi bastırılır; formun yanında
 *     sunucunun gizli bastığı uyarı açılır (yeniden dene ya da yenile), eski başarı uyarısı kalkar, girilenler korunur.
 *     Çevrimdışıyken aynı uyarı bağlantı notunu gösterir.
 *  3. Bot doğrulaması: bileşen (`x-ui.captcha mode="explicit"`) elle çizilir: form Livewire ile yeniden çizilse de `wire:ignore` alanı korunur ve her
 * kutu yalnız bir kez çizilir. Belirteç tek kullanımlıktır: sunucu başarısız gönderimde `support-turnstile-reset` yayınlar, kutu
 * sıfırlanıp yeni belirteç üretir. Betiğin adresi, site anahtarı, tema ve dil sunucudan veri niteliği olarak gelir (kodda sabit yok).
 */
import { revealCaptchaError } from '../ds/captcha.js';

const SELECTOR = '[data-turnstile]';

/** Sayfa yenilenirken yazılanların sekme içinde saklandığı anahtar öneki. */
const DRAFT_PREFIX = 'support:draft:';

/* ---------- Yazılanların korunması ---------- */

/** Livewire'a bağlı, metni korunabilen alanlar (dosya ve tuzak alan hariç). */
const boundFields = () => [...document.querySelectorAll('input[id], textarea[id], select[id]')].filter(
    (field) => field.type !== 'file'
        && [...field.attributes].some(({ name, value }) => name.startsWith('wire:model') && value !== 'website'),
);

const isChanged = (field) => {
    if (field.type === 'checkbox' || field.type === 'radio') return field.checked !== field.defaultChecked;
    if (field.tagName === 'SELECT') return [...field.options].some((option) => option.selected !== option.defaultSelected);

    return field.value !== field.defaultValue;
};

/** Ziyaretçinin sunucudan gelenden farklı bıraktığı değerler: alan kimliği -> değer. */
const snapshotFields = () => Object.fromEntries(
    boundFields().filter(isChanged).map((field) => [field.id, { value: field.value, checked: field.checked }]),
);

/** Saklanan değerleri alanlara yazar ve Livewire'ın görmesi için girdi olaylarını yayınlar. */
const restoreFields = (draft) => {
    Object.entries(draft).forEach(([id, { value, checked }]) => {
        const field = document.getElementById(id);

        if (!field) return;

        if (field.type === 'checkbox' || field.type === 'radio') field.checked = checked;
        else field.value = value;

        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.dispatchEvent(new Event('change', { bubbles: true }));
    });
};

const draftKey = () => `${DRAFT_PREFIX}${window.location.pathname}`;

/** Depolama kapalıysa (gizli kip, politika) sayfa yine yenilenir; yalnız yazılanlar taşınmaz. */
const reloadKeepingDraft = () => {
    try {
        window.sessionStorage.setItem(draftKey(), JSON.stringify(snapshotFields()));
    } catch {
        // Saklanamadı.
    }

    window.location.reload();
};

const takeStoredDraft = () => {
    try {
        const stored = window.sessionStorage.getItem(draftKey());

        window.sessionStorage.removeItem(draftKey());

        return JSON.parse(stored ?? '{}');
    } catch {
        return {};
    }
};

/* ---------- Hazır olma ---------- */

let ready = false;
let typed = {};

const waitNotices = () => document.querySelectorAll('[data-script-wait]');

/** Yükleme hatasında not beklemeden açılır (gecikmede onu stil açar: betik ayrıştırmayı bekletirken bu dosya da bekler). */
const showWaitNotices = () => {
    if (!ready) waitNotices().forEach((notice) => { notice.dataset.scriptWait = 'now'; });
};

/** Livewire hazır: sunucunun kapalı bastığı gönder düğmeleri açılır, önceden yazılanlar geri konur. */
const markReady = () => {
    if (ready) return;
    ready = true;

    document.querySelectorAll('[data-awaits-script]').forEach((button) => { button.disabled = false; });
    waitNotices().forEach((notice) => { notice.hidden = true; });
    restoreFields(typed);
    typed = {};
};

/* ---------- İstek hataları ---------- */

/** Bileşen kökü -> son başarısız isteği yineleyen işlev. */
const retries = new WeakMap();

const failureKind = (status) => {
    if (status === 419 || status === 403) return 'expired';
    if (status === 429) return 'throttled';

    return 'server';
};

const networkKind = () => (navigator.onLine === false ? 'offline' : 'network');

/** Bileşenin hata uyarısını istenen iletiyle açar; eski başarı uyarısı kalkar. Süresi dolmuş sayfada yalnız yenileme sunulur. */
const showFailure = (root, kind) => {
    const box = root.querySelector('[data-request-error]');

    if (!box) return;

    root.querySelectorAll('[data-request-success]').forEach((success) => { success.hidden = true; });
    box.querySelectorAll('[data-request-message]').forEach((message) => { message.hidden = message.dataset.requestMessage !== kind; });
    box.querySelector('[data-request-retry]').hidden = kind === 'expired';
    box.querySelector('[data-request-reload]').hidden = kind !== 'expired';
    box.dataset.kind = kind;
    box.hidden = false;
};

const hideFailure = (box) => { box.hidden = true; };

/**
 * Başarısız istekte bileşen yeniden çizilmez: Livewire'ın biçim kilidi ile meşgul durumu üst üste bindiğinden gönder düğmesi
 * kapalı kalır. Livewire kendi temizliğini bitirdikten sonra meşgul durumu taşıyan düğmeler açılır.
 */
const releaseButtons = (root) => window.setTimeout(() => {
    root.querySelectorAll('[wire\\:loading\\.delay\\.none\\.attr="disabled"]').forEach((button) => { button.disabled = false; });
});

/** Başarısız eylemi yineler: form gönderimi ve düğme eylemi kendi yolundan (kilitleme, yükleme görünümü) yeniden tetiklenir. */
const retryFor = (component, actions) => () => {
    const root = component.el;
    const form = root.querySelector('form[wire\\:submit]');

    if (form && actions.includes(form.getAttribute('wire:submit'))) {
        form.requestSubmit();

        return;
    }

    const button = actions.map((name) => root.querySelector(`[wire\\:click="${CSS.escape(name)}"]`)).find(Boolean);

    if (button) button.click();
    else component.$wire.$commit();
};

const handleRequests = () => {
    window.Livewire.interceptRequest(({ request, onError, onFailure }) => {
        const report = (kind) => request.messages.forEach((message) => {
            retries.set(message.component.el, retryFor(message.component, [...message.actions].map((action) => action.name)));
            showFailure(message.component.el, kind);
            releaseButtons(message.component.el);
        });

        // Yeni istek: aynı bileşenin eski uyarısı kalkar.
        request.messages.forEach((message) => message.component.el.querySelectorAll('[data-request-error]').forEach(hideFailure));

        onError(({ response, preventDefault }) => {
            preventDefault();
            report(failureKind(response.status));
        });
        onFailure(() => report(networkKind()));
    });
};

document.addEventListener('click', (event) => {
    const control = event.target.closest?.('[data-request-retry], [data-request-reload]');

    if (!control) return;

    if (control.matches('[data-request-reload]')) {
        reloadKeepingDraft();

        return;
    }

    const box = control.closest('[data-request-error]');
    const retry = retries.get(box.closest('[wire\\:id]'));

    hideFailure(box);
    retry?.();
});

window.addEventListener('offline', () => {
    document.querySelectorAll('[wire\\:id]').forEach((root) => showFailure(root, 'offline'));
});

window.addEventListener('online', () => {
    document.querySelectorAll('[data-request-error][data-kind="offline"]').forEach(hideFailure);
});

/** Kutu -> sağlayıcının bileşen kimliği (sıfırlama bu kimlikle yapılır). */
const widgets = new WeakMap();

/** Betik tek sefer yüklenir; ikinci istek aynı sözü bekler. */
let loading = null;

const loadScript = (url) => {
    if (window.turnstile) return Promise.resolve();
    if (loading) return loading;

    loading = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = `${url}${url.includes('?') ? '&' : '?'}render=explicit`;
        script.async = true;
        script.defer = true;
        script.onload = () => resolve();
        script.onerror = () => {
            // Başarısız yükleme hatırlanmaz: etiket kaldırılır ve sonraki deneme betiği yeniden ister.
            loading = null;
            script.remove();
            reject(new Error('turnstile'));
        };
        document.head.append(script);
    });

    return loading;
};

/** Kutunun "yüklenemedi" iletisini kapatır (yeniden deneme başarılı oldu). */
const hideCaptchaError = (box) => {
    const message = box.closest('.ui-captcha')?.querySelector('[data-captcha-error]');

    if (message) message.hidden = true;
};

/** Doğrulama belirtecini sunucuya göndermeden, bileşenin özelliğine yazar; form gönderilince birlikte gider. */
const publish = (box, token) => {
    const root = box.closest('[wire\\:id]');
    const component = root && window.Livewire ? window.Livewire.find(root.getAttribute('wire:id')) : null;

    component?.$set('turnstileToken', token, false);
};

const mount = async (box) => {
    if (box.dataset.turnstileMounted) return;
    box.dataset.turnstileMounted = 'true';

    try {
        await loadScript(box.dataset.scriptUrl);

        widgets.set(box, window.turnstile.render(box, {
            sitekey: box.dataset.siteKey,
            theme: box.dataset.theme,
            language: box.dataset.language,
            callback: (token) => publish(box, token),
            'expired-callback': () => publish(box, ''),
            'error-callback': () => publish(box, ''),
        }));
        hideCaptchaError(box);
    } catch {
        delete box.dataset.turnstileMounted;
        revealCaptchaError(box);
    }
};

const mountAll = () => document.querySelectorAll(SELECTOR).forEach(mount);

/** Kutuyu sıfırlar: eski belirteç atılır, sağlayıcı yenisini `callback` ile verir. */
const reset = (box) => {
    publish(box, '');

    if (widgets.has(box)) window.turnstile.reset(widgets.get(box));
};

// Livewire olayı bileşenin kök öğesinden yükselir: yalnız o formun kutusu sıfırlanır.
window.addEventListener('support-turnstile-reset', (event) => {
    const origin = event.target instanceof Element ? event.target : document;

    origin.querySelectorAll(SELECTOR).forEach(reset);
});

document.addEventListener('DOMContentLoaded', mountAll);

// Yüklenemeyen doğrulama, ziyaretçi forma döndüğünde ya da bağlantı geri geldiğinde yeniden denenir.
document.addEventListener('focusin', (event) => event.target.closest?.('form')?.querySelectorAll(SELECTOR).forEach(mount));
window.addEventListener('online', mountAll);

// Livewire alanları sunucu değeriyle doldurmadan ÖNCE yazılanlar alınır; istek kancası da bu anda kurulur.
document.addEventListener('livewire:init', () => {
    typed = { ...takeStoredDraft(), ...snapshotFields() };
    handleRequests();
});

document.addEventListener('livewire:initialized', () => {
    window.Livewire.hook('morphed', mountAll);
    markReady();
    mountAll();
});

// Betik yüklenemezse (engelleyici, ağ) ya da gecikirse ziyaretçi düğmenin neden kapalı olduğunu görür.
window.addEventListener('error', (event) => {
    if (event.target instanceof HTMLScriptElement && event.target.src.includes('livewire')) showWaitNotices();
}, true);
window.addEventListener('load', () => {
    if (!window.Livewire) showWaitNotices();
});
