'use strict';

/*
 * Genel site hizmet işçisi (service worker). Panelin işçisinden (sw.js) ayrıdır ve onunla hiçbir durum paylaşmaz.
 *
 * Sunucu bu dosyanın başına PWA_BUILD (yapı kimliği) ve PWA_CONFIG (yapılandırma) ekler (App\Site\Pwa\SiteServiceWorker).
 *
 * Kurallar:
 *  - Gezinme (sayfa): önce ağ (navigation preload ile), yavaşsa ya da başarısızsa önbellekteki sayfa, o da yoksa çevrimdışı sayfa.
 *    Yalnız çerezsiz, herkese açık (Cache-Control: public) ve sorgusuz 200 HTML yanıtları saklanır; kullanıcıya özel ya da dile
 *    göre değişen yanıt (private/no-store, Vary: Cookie/Accept-Language) asla saklanmaz. Sayfa adresi dili zaten içerir.
 *    Saklanan kopya da yalnız sayfayı değiştirmeyen sorgulu (ya da sorgusuz) adreslere verilir: `?page=2` çevrimdışıyken ilk
 *    sayfayı göstermez. Silinen içeriğin (404/410) saklı kopyası iki yapı önbelleğinden de atılır.
 *  - Özetli statik dosyalar (/build/, yazı tipleri, ikonlar): önbellek öncelikli. Görseller: eskiyi ver, arkada yenile (sınırlı).
 *  - Dışlanan gezinmeler (panel/API/Livewire/ödeme/destek/durum adresleri ve arama/form uçları; yapılandırmadaki desenlerle
 *    ayrılır): yanıt olduğu gibi geçirilir ve HİÇBİR önbelleğe yazılmaz; yalnız ağ yoksa çevrimdışı sayfaya düşülür. Gezinme
 *    yine yanıtlanır, çünkü navigation preload açıkken yanıtlanmayan gezinmede tarayıcı isteği ikinci kez gönderir (sunucu
 *    flash iletisini, hata özetini ve eski girdiyi ilk istekte tüketir, ziyaretçi boş sayfa görürdü).
 *  - Dokunulmayanlar: POST ve diğer yöntemler, başka kaynaklar, aralık (Range) istekleri ve dışlanan alt kaynak istekleri.
 *  - Yeni sürüm kendiliğinden devralmaz (form ortasında yeniden yükleme veri kaybettirir): kurulur ve bekler; sayfadaki durum
 *    şeridi "Yeni sürüm hazır" der, kullanıcı "Yenile" deyince SKIP_WAITING mesajı gelir. Önceki sürümün önbelleği bir sürüm
 *    daha tutulur (açık sekmedeki eski sayfa kendi dosyalarını bulabilsin), ondan eskisi silinir.
 */

const CACHE_PREFIX = `${PWA_CONFIG.cachePrefix}-${PWA_CONFIG.surface}-`;
const SHELL_CACHE = `${CACHE_PREFIX}shell-${PWA_BUILD}`;
const PAGE_CACHE = `${CACHE_PREFIX}pages-${PWA_BUILD}`;
const ASSET_CACHE = `${CACHE_PREFIX}assets`;
const IMAGE_CACHE = `${CACHE_PREFIX}images`;
const META_CACHE = `${CACHE_PREFIX}meta`;

/* Önbellekte tutulan son iki yapı kimliğinin kaydı için yapay anahtar (gerçek bir adres değildir). */
const BUILDS_KEY = `${self.location.origin}/__sw/builds`;

/* Sayfa damgası: saklanan her sayfaya kaydedildiği an yazılır (geçerlilik süresi için). */
const STORED_AT = 'x-sw-stored-at';

const PAGE_PATTERN = new RegExp(PWA_CONFIG.pagePattern);
const DYNAMIC_PATTERN = new RegExp(PWA_CONFIG.dynamicPattern);
const SHELL_PATHS = new Set(PWA_CONFIG.precache.map((path) => new URL(path, self.location.origin).pathname));

/* ---------- Yaşam döngüsü ---------- */

self.addEventListener('install', (event) => {
    // skipWaiting bilerek çağrılmaz: yeni sürüm kullanıcı onayıyla devralır (bkz. message olayı).
    event.waitUntil(precache());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(activate());
});

self.addEventListener('message', (event) => {
    const type = event.data?.type;

    if (type === 'SKIP_WAITING') {
        self.skipWaiting();
    } else if (type === 'CLEAR_CACHES') {
        // Çıkış ya da ayar kapanışı: bu işçinin tüm önbelleklerini sil.
        event.waitUntil(clearOwnCaches());
    }
});

/** Çevrimdışı sayfa (zorunlu) ve kabuk dosyaları (en iyi çaba) yüklenir; zorunlu olan alınamazsa kurulum başarısız olur. */
async function precache() {
    const cache = await caches.open(SHELL_CACHE);

    await cache.add(new Request(PWA_CONFIG.offlineUrl, { cache: 'reload' }));
    await Promise.allSettled(PWA_CONFIG.precache.map((path) => cache.add(new Request(path, { cache: 'reload' }))));
}

async function activate() {
    const builds = await rememberBuild();
    const keep = new Set([ASSET_CACHE, IMAGE_CACHE, META_CACHE, ...builds.flatMap((build) => [shellCacheOf(build), pageCacheOf(build)])]);

    const names = await caches.keys();
    await Promise.all(names.filter((name) => name.startsWith(CACHE_PREFIX) && !keep.has(name)).map((name) => caches.delete(name)));

    if (self.registration.navigationPreload) {
        await self.registration.navigationPreload.enable();
    }

    await self.clients.claim();
}

async function clearOwnCaches() {
    const names = await caches.keys();

    await Promise.all(names.filter((name) => name.startsWith(CACHE_PREFIX)).map((name) => caches.delete(name)));
}

/* ---------- Sürüm kaydı ---------- */

const shellCacheOf = (build) => `${CACHE_PREFIX}shell-${build}`;
const pageCacheOf = (build) => `${CACHE_PREFIX}pages-${build}`;

/** Bilinen yapı kimlikleri, en yeni önce (en çok iki). Kayıt yoksa ya da bozuksa yalnız geçerli yapı. */
async function knownBuilds() {
    try {
        const stored = await caches.match(BUILDS_KEY, { cacheName: META_CACHE });
        const builds = stored ? await stored.json() : [];

        return Array.isArray(builds) && builds.length > 0 ? builds : [PWA_BUILD];
    } catch {
        return [PWA_BUILD];
    }
}

/** Geçerli yapıyı kayda ekler; önceki yapı bir sürüm daha tutulur. */
async function rememberBuild() {
    const previous = (await knownBuilds()).filter((build) => build !== PWA_BUILD);
    const builds = [PWA_BUILD, ...previous].slice(0, 2);
    const meta = await caches.open(META_CACHE);

    await meta.put(BUILDS_KEY, new Response(JSON.stringify(builds), { headers: { 'content-type': 'application/json' } }));

    return builds;
}

/* ---------- İstek yönlendirme ---------- */

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        // Aynı kaynaklı HER GET gezinmesi ön yükleme yanıtını tüketir (bkz. başlık).
        event.respondWith(isPage(url) ? navigate(event, url) : passThrough(event));

        return;
    }

    // Aralık istekleri (medya akışı) kısmi yanıt döner; önbelleğe uygun değildir.
    if (request.headers.has('range')) {
        return;
    }

    if (SHELL_PATHS.has(url.pathname)) {
        event.respondWith(shellFirst(request));
    } else if (hasPrefix(url, PWA_CONFIG.assetPrefixes)) {
        event.respondWith(cacheFirst(event, ASSET_CACHE, PWA_CONFIG.maxAssets));
    } else if (request.destination === 'image' && hasPrefix(url, PWA_CONFIG.imagePrefixes)) {
        event.respondWith(staleWhileRevalidate(event, IMAGE_CACHE, PWA_CONFIG.maxImages));
    }
});

/** Adres, işçinin yönettiği bir sayfa mı? (Ayrılmış uçlar, dosya benzeri yollar ve dinamik uçlar hariç.) */
function isPage(url) {
    const path = url.pathname.toLowerCase();

    return PAGE_PATTERN.test(path) && !DYNAMIC_PATTERN.test(path);
}

function hasPrefix(url, prefixes) {
    return prefixes.some((prefix) => url.pathname.startsWith(prefix));
}

/* ---------- Gezinme ---------- */

/**
 * Önce ağ: navigation preload yanıtı ya da normal istek. Ağ `networkTimeoutMs` içinde yanıt vermezse önbellekteki sayfa
 * gösterilir (yoksa ağ beklenir); ağ yoksa ya da sunucu ulaşılamazsa önbellekteki sayfa, o da yoksa çevrimdışı sayfa.
 */
async function navigate(event, url) {
    const network = fetchPage(event).then((response) => response, () => undefined);
    const timeout = new Promise((resolve) => setTimeout(() => resolve(null), PWA_CONFIG.networkTimeoutMs));

    let response = await Promise.race([network, timeout]);

    if (response === null) {
        const cached = await findPage(url);

        if (cached) {
            // Yavaş ağ: eski kopya hemen gösterilir, ağ yanıtı gelince sonraki ziyaret için saklanır.
            event.waitUntil(network.then((late) => (late ? storePage(url, late) : undefined)));

            return cached;
        }

        response = await network;
    }

    // Ağ yok: saklanan sayfa, o da yoksa çevrimdışı sayfa.
    if (response === undefined) {
        return (await findPage(url)) ?? (await offlinePage()) ?? Response.error();
    }

    // Sunucu ulaşılamaz: saklanan sayfa varsa o; yoksa sunucunun kendi (bakım) sayfası olduğu gibi gösterilir.
    if (isOriginDown(response)) {
        return (await findPage(url)) ?? response;
    }

    event.waitUntil(storePage(url, response.clone()));

    return response;
}

/** Dışlanan gezinme: sunucunun yanıtı olduğu gibi (saklanmadan); ağ yoksa çevrimdışı sayfa. */
async function passThrough(event) {
    try {
        return await fetchPage(event);
    } catch {
        return (await offlinePage()) ?? Response.error();
    }
}

/** Gezinmenin tek ağ isteği: ön yükleme yanıtı varsa odur, yoksa istek burada gönderilir. */
async function fetchPage(event) {
    const preloaded = await event.preloadResponse;

    return preloaded ?? fetch(event.request);
}

/** Ters vekilin "arka uç yok" yanıtları: önbellekteki sayfa bu hata yanıtından iyidir. */
const isOriginDown = (response) => [502, 503, 504].includes(response.status);

async function offlinePage() {
    return (await caches.match(PWA_CONFIG.offlineUrl, { cacheName: SHELL_CACHE })) ?? (await caches.match(PWA_CONFIG.offlineUrl));
}

/* ---------- Sayfa önbelleği ---------- */

/** Anahtar: kaynak + küçük harfli, sonu `/` ile biten yol (sunucunun kanonik biçimi); sorgu dizgesi anahtara girmez. */
function pageKey(url) {
    const path = url.pathname.toLowerCase().replace(/\/{2,}/g, '/');

    return url.origin + (path.endsWith('/') ? path : `${path}/`);
}

/** Sorgu dizgesi sayfayı değiştirmiyor mu? (Her anahtar yok sayılanlardan ya da `utm_*`.) */
const isSamePage = (url) => [...url.searchParams.keys()].every((key) => PWA_CONFIG.ignoredQuery.includes(key) || key.startsWith('utm_'));

/** İçeriğin kalıcı olarak yok olduğunu bildiren yanıtlar. */
const isGone = (response) => [404, 410].includes(response.status);

/** Saklanan sayfayı bulur: geçerli ve önceki yapının önbelleğinde, süresi dolmamış olanı. */
async function findPage(url) {
    if (!isSamePage(url)) {
        return undefined;
    }

    const key = pageKey(url);

    for (const build of await knownBuilds()) {
        const stored = await caches.match(key, { cacheName: pageCacheOf(build) });

        if (stored && Date.now() - Number(stored.headers.get(STORED_AT)) < PWA_CONFIG.pageTtlSeconds * 1000) {
            return stored;
        }
    }

    return undefined;
}

/** Saklanan sayfayı geçerli ve önceki yapının önbelleğinden siler. */
async function forgetPage(url) {
    const key = pageKey(url);

    for (const build of await knownBuilds()) {
        const cache = await caches.open(pageCacheOf(build));
        await cache.delete(key);
    }
}

/** Yalnız herkese açık, çerezsiz, sorgusuz 200 HTML yanıtı saklanır; silinen sayfanın kopyası atılır; gerisi sessizce atlanır. */
async function storePage(url, response) {
    if (isGone(response) && isSamePage(url)) {
        await forgetPage(url);

        return;
    }

    if (!isStorable(url, response)) {
        return;
    }

    const headers = new Headers(response.headers);
    headers.set(STORED_AT, String(Date.now()));

    const stored = new Response(await response.blob(), { status: 200, statusText: response.statusText, headers });
    const cache = await caches.open(PAGE_CACHE);
    const key = pageKey(url);

    // Silip yeniden yazmak sayfayı sıranın sonuna taşır: en az kullanılan en başta kalır ve sınır aşılınca o atılır.
    await cache.delete(key);
    await cache.put(key, stored);
    await trim(cache, PWA_CONFIG.maxPages);
}

function isStorable(url, response) {
    if (response.status !== 200 || response.type !== 'basic' || response.redirected) {
        return false;
    }

    const header = (name) => (response.headers.get(name) ?? '').toLowerCase();

    return header('content-type').includes('text/html')
        && header('cache-control').includes('public')
        && !/no-store|private/.test(header('cache-control'))
        && !/\*|cookie|accept-language/.test(header('vary'))
        && !header('content-disposition').includes('attachment')
        && isSamePage(url);
}

/* ---------- Statik dosya ve görsel önbelleği ---------- */

/** Kabuk dosyaları (çevrimdışı sayfanın stil/betik/yazı tipi): kurulumda yüklenen kopya öncelikli, yoksa ağ. */
async function shellFirst(request) {
    const hit = await caches.match(request, { cacheName: SHELL_CACHE });

    return hit ?? fetch(request);
}

/** Özetli (içeriği adında) dosyalar değişmez: önbellekte varsa ağa gidilmez. */
async function cacheFirst(event, cacheName, limit) {
    const cache = await caches.open(cacheName);
    const hit = await cache.match(event.request);

    if (hit) {
        return hit;
    }

    const response = await fetch(event.request);

    if (isCacheableAsset(response)) {
        event.waitUntil(cache.put(event.request, response.clone()).then(() => trim(cache, limit)));
    }

    return response;
}

/** Görseller: varsa eskisi hemen verilir, ağdan güncellenir; yoksa ağ. Sayısı sınırlıdır. */
async function staleWhileRevalidate(event, cacheName, limit) {
    const cache = await caches.open(cacheName);
    const hit = await cache.match(event.request);

    const refresh = fetch(event.request).then(async (response) => {
        if (isCacheableAsset(response)) {
            await cache.put(event.request, response.clone());
            await trim(cache, limit);
        }

        return response;
    });

    if (hit) {
        event.waitUntil(refresh.catch(() => undefined));

        return hit;
    }

    return refresh;
}

const isCacheableAsset = (response) => response.status === 200 && response.type === 'basic';

/** Önbellek en eski girdiden başlayarak sınıra indirilir (anahtar sırası ekleme sırasıdır). */
async function trim(cache, limit) {
    const keys = await cache.keys();

    await Promise.all(keys.slice(0, Math.max(0, keys.length - limit)).map((key) => cache.delete(key)));
}
