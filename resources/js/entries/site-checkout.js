/**
 * Ödeme formu iyileştirmesi (yalnız JS varken yüklenir; form JS'siz de tam çalışır).
 *
 * Bu betik fiyat hesaplamaz: tutarların tek kaynağı sunucudur. Yaptıkları:
 *  1. Seçim değişince (plan, dönem, para birimi, modül, ülke, fatura tipi, vergi numarası, kupon) formu `summary` ucuna gönderir ve
 *     değişen seçime bağlı parçaları (özet, modül, para birimi, dönemler) sunucunun hesapladığı HTML ile yerine koyar;
 *  2. "Özeti Güncelle" düğmesini gizler (artık otomatik) ve kupon/önizleme gönderimini sayfa yenilemeden yapar;
 *  3. Bireysel faturada vergi numarası ve dairesi alanlarını gizler;
 *  4. Siparişi tamamlayan gönderimi bir kez gönderir (çift tıklama ikinci sipariş açmaz; sunucu belirteçle de korur), düğmeyi
 *     meşgul gösterir ve süren güncelleme bitmeden gönderilirse eskimiş tutarla gitmesin diye bekletir;
 *  5. Güncelleme başarısızsa (ret yanıtı ya da ağ hatası) sunucunun gizli bastığı uyarıyı açar, tutarları "güncel değil" işaretler,
 *     elle güncelleme düğmelerini geri getirir ve tutar tazelenene dek siparişi göndermez. Oturum süresi dolmuşsa (419) yeniden
 *     deneme sayfayı yeniler.
 *
 * Hatalı gönderimden dönüşte odak ortak hata özetindedir (`x-ui.error-summary`).
 */
const FORM_SELECTOR = 'form[data-checkout-form]';

/** Ardışık değişikliklerin tek istekte toplanma gecikmesi (ms). */
const DEBOUNCE_MS = 250;

/** Önizleme isteği bu sürede yanıtlanmazsa başarısız sayılır; özet sonsuza dek "meşgul" kalmaz (ms). */
const REQUEST_TIMEOUT_MS = 15000;

/** Oturum belirteci geçersiz: arka plan isteği artık başarılı olamaz. */
const STATUS_EXPIRED = 419;

/** Yeniden denemede tüm seçime bağlı parçalar tazelenir. */
const ALL_PARTS = ['summary', 'modules', 'currency', 'periods'];

/** Düğmeyi meşgul gösterir (genişlik değişmez; görünüm `ui-button.is-busy`) ya da eski haline döndürür. */
const setBusy = (button, busy) => {
    if (!button) return;
    button.classList.toggle('is-busy', busy);

    if (busy) {
        button.setAttribute('aria-busy', 'true');
    } else {
        button.removeAttribute('aria-busy');
    }
};

/** Alan adı -> yenilenecek parçalar: plan her şeyi, para birimi dönemleri, diğerleri yalnız özeti etkiler. */
const PARTS_BY_FIELD = {
    plan: ['summary', 'modules', 'currency', 'periods'],
    currency: ['summary', 'periods'],
    period: ['summary'],
    'modules[]': ['summary'],
    country: ['summary'],
    invoice_type: ['summary'],
    tax_id: ['summary'],
    coupon: ['summary'],
};

function initCheckout(form) {
    const url = form.dataset.summaryUrl;
    const staleNotice = form.ownerDocument.querySelector('[data-checkout-stale]');
    const taxBlock = form.querySelector('[data-checkout-tax]');

    let timer = null;
    let controller = null;
    let inflight = [];
    let pending = null;
    let submitting = false;
    /** Son güncelleme başarısızsa HTTP durumu (ağ hatasında 0), tutarlar güncelse null. */
    let failure = null;
    const queued = new Set();

    const part = (name) => form.ownerDocument.querySelector(`[data-checkout-part="${name}"]`);

    /** Bireysel faturada vergi alanları gizlenir; sunucu da bu durumda değerleri yok sayar. */
    const syncKind = () => {
        if (!taxBlock) return;
        const kind = form.querySelector('input[name="invoice_type"]:checked');
        taxBlock.hidden = kind?.value !== 'corporate';
    };

    /**
     * Elle güncelleme düğmeleri yalnız güncelleme başarısızken görünür; özet yeniden basılınca da bu kural yeniden uygulanır.
     * Başarısızlıkta uyarı açılır ve ekrandaki tutarlar "güncel değil" işaretlenir.
     */
    const syncState = () => {
        const stale = failure !== null;
        const doc = form.ownerDocument;

        doc.querySelectorAll('[data-checkout-manual]').forEach((button) => {
            button.hidden = !stale;
        });
        part('summary')?.toggleAttribute('data-stale', stale);
        doc.querySelectorAll('[data-checkout-stale-mark]').forEach((mark) => {
            mark.hidden = !stale;
        });
        const body = staleNotice?.querySelector('[data-checkout-stale-body]');
        if (body) body.hidden = !stale;
    };

    /** Sunucudan taze parçaları alır ve istenenleri yerine koyar; hata olursa son geçerli görünüm "güncel değil" işaretiyle kalır. */
    const refresh = async (requested) => {
        // Yarıda kalan önceki isteğin parçaları kaybolmasın: yeni isteğe eklenir.
        controller?.abort();
        const names = [...new Set([...requested, ...inflight])];
        inflight = names;
        const mine = new AbortController();
        controller = mine;
        const summary = part('summary');
        summary?.setAttribute('aria-busy', 'true');

        const body = new FormData(form);
        body.set('action', 'preview');
        // Zaman aşımı da isteği iptal eder; yerine yenisi gönderilen iptalden `timedOut` ile ayrılır.
        let timedOut = false;
        const timer = window.setTimeout(() => {
            timedOut = true;
            mine.abort();
        }, REQUEST_TIMEOUT_MS);

        try {
            const response = await fetch(url, {
                method: 'POST',
                body,
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                signal: mine.signal,
            });

            if (!response.ok) {
                inflight = [];
                failure = response.status;
                syncState();
                return;
            }

            const { parts } = await response.json();
            // Düğmelerin durumu özete bağlıdır: özet yenilenince onlar da yenilenir; odak düğmedeyse yenisine geçer.
            const targets = names.includes('summary') ? [...names, 'actions'] : names;
            const placeFocused = part('actions')?.contains(form.ownerDocument.activeElement);
            targets.forEach((name) => {
                const target = part(name);
                if (target && typeof parts[name] === 'string') target.innerHTML = parts[name];
            });
            inflight = [];
            failure = null;
            const retried = staleNotice?.contains(form.ownerDocument.activeElement);
            syncState();
            // Yeniden deneme düğmesi gizlenince odak <body>'ye düşmesin: tazelenen özetin eylemine geçer.
            if (retried || placeFocused) form.ownerDocument.querySelector('[data-checkout-place]')?.focus();
        } catch (error) {
            // Yerine yenisi gönderilen istek hata değildir; ağ hatası ya da bozuk yanıt tutarı eskitir.
            if (error.name !== 'AbortError' || timedOut) {
                inflight = [];
                failure = 0;
                syncState();
            }
        } finally {
            window.clearTimeout(timer);
            // Daha yeni bir istek başladıysa meşgul işareti onundur.
            if (controller === mine) summary?.removeAttribute('aria-busy');
        }
    };

    /** Toplanan değişiklikleri hemen tek istekte gönderir; süren ya da başlatılan güncellemenin sözünü döndürür. */
    const flush = () => {
        clearTimeout(timer);
        const batch = [...queued];
        queued.clear();

        if (batch.length > 0) {
            const run = refresh(batch).finally(() => {
                // Yalnız hâlâ en yeni söz bizimsek temizle; iptal edilen eski isteğin sonu yenisini silmesin.
                if (pending === run) {
                    pending = null;
                }
            });
            pending = run;
        }

        return pending;
    };

    /** Değişiklikleri toplar; gecikme dolunca tek istek atar. */
    const schedule = (names) => {
        names.forEach((name) => queued.add(name));
        clearTimeout(timer);
        timer = setTimeout(flush, DEBOUNCE_MS);
    };

    syncState();
    syncKind();

    form.addEventListener('change', (event) => {
        const name = event.target?.name;

        if (name === 'invoice_type') syncKind();
        if (PARTS_BY_FIELD[name]) schedule(PARTS_BY_FIELD[name]);
    });

    form.addEventListener('submit', (event) => {
        const action = event.submitter?.value;

        // Önizleme (kupon uygula, özeti güncelle): sayfa yenilenmeden sunucuda yeniden hesaplanır.
        if (action === 'preview') {
            event.preventDefault();

            if (failure === STATUS_EXPIRED) {
                window.location.reload();
                return;
            }

            schedule(failure === null ? ['summary'] : ALL_PARTS);
            return;
        }

        // Güncelleme sürerken ya da beklerken tutar eskimiş olabilir: güncelleme bitince (düğme yenilenmiş olabilir) gönderim yeniden denenir.
        if (pending || queued.size > 0) {
            event.preventDefault();
            Promise.resolve(flush()).finally(() => form.requestSubmit(form.ownerDocument.querySelector('button[name="action"][value="place"]')));
            return;
        }

        // Tutar güncel değilken sipariş gönderilmez: uyarıya odaklanılır, kullanıcı önce yeniden dener.
        if (failure !== null) {
            event.preventDefault();
            staleNotice?.focus();
            return;
        }

        if (submitting) {
            event.preventDefault();
            return;
        }

        submitting = true;
        setBusy(event.submitter, true);
    });

    // Geri tuşuyla dönülen (bfcache) sayfada gönderim kilidi açılır.
    window.addEventListener('pageshow', () => {
        submitting = false;
        form.ownerDocument.querySelectorAll('[data-checkout-place]').forEach((button) => setBusy(button, false));
    });
}

document.querySelectorAll(FORM_SELECTOR).forEach(initCheckout);

// Ödeme bağlantısı sayfası: "Şimdi Öde" yalnız bir kez gönderilir.
document.querySelectorAll('form[data-checkout-once]').forEach((form) => {
    let sent = false;
    form.addEventListener('submit', (event) => {
        if (sent) event.preventDefault();
        sent = true;
        setBusy(form.querySelector('button[type="submit"]'), true);
    });
    window.addEventListener('pageshow', () => {
        sent = false;
        setBusy(form.querySelector('button[type="submit"]'), false);
    });
});
