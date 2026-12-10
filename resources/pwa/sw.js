'use strict';

/*
 * Yönetim paneli service worker'ı (site yüzeyinin işçisi: `site-sw.js`).
 *
 * PWA_BUILD ve PWA_CONFIG sunucu tarafından bu dosyanın başına eklenir (ServiceWorkerController).
 *
 * VERİ KURALI: kimlik doğrulamalı HTML, Livewire/Filament yanıtları ve JSON ASLA önbelleğe alınmaz.
 * Yalnızca sürümlü statik varlıklar ve kurulumda yüklenen çevrimdışı sayfa saklanır; böylece önbellekte
 * kullanıcıya ait veri bulunmaz ve çıkışta temizlik gerekmez.
 */

const STATIC_CACHE = `${PWA_CONFIG.cachePrefix}-${PWA_CONFIG.surface}-static-${PWA_BUILD}`;
const SHELL_CACHE = `${PWA_CONFIG.cachePrefix}-${PWA_CONFIG.surface}-shell-${PWA_BUILD}`;
const OWN_CACHE_PREFIX = `${PWA_CONFIG.cachePrefix}-${PWA_CONFIG.surface}-`;

/* ---------- Yaşam döngüsü ---------- */

self.addEventListener('install', (event) => {
    // skipWaiting bilerek çağrılmaz: form ortasında yeniden yükleme veri kaybettirir (bkz. message olayı).
    event.waitUntil(precache());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const names = await caches.keys();
        const stale = names.filter((name) => name.startsWith(OWN_CACHE_PREFIX) && ![STATIC_CACHE, SHELL_CACHE].includes(name));
        await Promise.all(stale.map((name) => caches.delete(name)));

        if (self.registration.navigationPreload) {
            await self.registration.navigationPreload.enable();
        }

        // İlk kurulumda sayfayı hemen denetler; güncellemede kullanıcı "Yenile" deyince devralır.
        await self.clients.claim();
    })());
});

self.addEventListener('message', (event) => {
    if (event.data?.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

/* ---------- İstek yönlendirme ---------- */

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (!shouldHandle(request, url)) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(navigate(event));
    } else if (url.pathname.startsWith('/build/assets/')) {
        event.respondWith(cacheFirst(event));
    } else if (PWA_CONFIG.staticPrefixes.some((prefix) => url.pathname.startsWith(prefix))) {
        event.respondWith(staleWhileRevalidate(event));
    }
});

/** Yalnızca aynı kaynaklı, Range'siz GET istekleri; dışlama listesindeki yollara dokunulmaz. */
function shouldHandle(request, url) {
    return request.method === 'GET'
        && url.origin === self.location.origin
        && !request.headers.has('range')
        && !PWA_CONFIG.bypassPrefixes.some((prefix) => url.pathname.startsWith(prefix));
}

/* ---------- Stratejiler ---------- */

/** Gezinme: yalnızca ağ; ağ yoksa çevrimdışı sayfa. HTML asla saklanmaz. */
async function navigate(event) {
    try {
        return (await event.preloadResponse) || await fetch(event.request);
    } catch {
        const cache = await caches.open(SHELL_CACHE);

        return (await cache.match(PWA_CONFIG.offlineUrl)) || Response.error();
    }
}

/** İçeriği hash'li dosyalar: önbellek öncelikli. */
async function cacheFirst(event) {
    const { request } = event;
    const cache = await caches.open(STATIC_CACHE);
    const cached = await cache.match(request);

    if (cached) {
        return cached;
    }

    const response = await fetch(request);

    // Yazım arka planda sürer: yanıt önbellek işi (put + trim) beklenmeden hemen döner.
    event.waitUntil(store(cache, request, response.clone()));

    return response;
}

/** Sürümsüz statik dosyalar: önbellekten ver, arkada tazele. */
async function staleWhileRevalidate(event) {
    const { request } = event;
    const cache = await caches.open(STATIC_CACHE);
    const cached = await cache.match(request);
    const refresh = fetch(request)
        .then(async (response) => {
            await store(cache, request, response.clone());

            return response;
        })
        .catch(() => cached);

    // Önbellekten yanıt verildiğinde tazeleme worker kapanmadan tamamlansın.
    event.waitUntil(refresh);

    return cached || refresh;
}

/* ---------- Önbellek yardımcıları ---------- */

async function precache() {
    const cache = await caches.open(SHELL_CACHE);
    const load = (url) => cache.add(new Request(url, { cache: 'reload' }));

    // Çevrimdışı sayfa ZORUNLUDUR: yüklenemezse kurulum başarısız olur ve bir sonraki denemede yeniden denenir.
    await load(PWA_CONFIG.offlineUrl);

    // İkonlar isteğe bağlıdır (ilk istekte üretilir): biri başarısız olsa da worker etkinleşir.
    await Promise.allSettled(PWA_CONFIG.precache.map(load));
}

/** Önbelleğe yazmanın TEK noktası: her yazım isCacheable kapısından geçer. */
async function store(cache, request, response) {
    if (!isCacheable(response)) {
        return;
    }

    try {
        await cache.put(request, response);
        await trim(cache);
    } catch {
        // Kota/yazma hatası: önbellek isteğe bağlıdır, yanıt zaten ağdan verildi.
    }
}

/** Önbellek kapısı: başarılı, aynı kaynaklı, çerezsiz ve özel/no-store olmayan tam yanıtlar. */
function isCacheable(response) {
    const control = response.headers.get('cache-control') || '';

    return response.ok
        && response.status === 200
        && response.type === 'basic'
        && !response.headers.has('set-cookie')
        && !/no-store|private/i.test(control);
}

/** En eski kayıtları silerek önbelleği sınırlar (FIFO). */
async function trim(cache) {
    const keys = await cache.keys();
    const excess = keys.length - PWA_CONFIG.maxStaticEntries;

    for (let index = 0; index < excess; index++) {
        await cache.delete(keys[index]);
    }
}
