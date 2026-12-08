'use strict';

/*
 * Kendini kaldıran service worker: PWA kapatıldığında eski kurulumları temizler.
 * Tüm önbellekleri siler, kaydı iptal eder ve açık sayfaları yeniden yükler.
 */

self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const names = await caches.keys();
        await Promise.all(names.map((name) => caches.delete(name)));
        await self.registration.unregister();

        const windows = await self.clients.matchAll({ type: 'window' });
        windows.forEach((client) => client.navigate(client.url));
    })());
});
