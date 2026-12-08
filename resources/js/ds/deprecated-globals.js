/**
 * Kullanımdan kaldırılan tarayıcı global'lerini etkisizleştirir.
 *
 * Alpine'in CSP derlemesi başlarken `globalThis` üzerindeki her özelliği okur. Chrome'da `window.fence`
 * (Fenced Frames API) okunduğunda kullanımdan kaldırma uyarısı verir; sitenin bu API ile ilgisi yoktur.
 * Alpine yüklenmeden ÖNCE çalışmalıdır (`entries/ds.js` içinde ilk içe aktarma).
 */
if ('fence' in window) {
    try {
        Object.defineProperty(window, 'fence', { value: undefined, configurable: true, writable: true });
    } catch {
        // Özellik yeniden tanımlanamıyorsa tarayıcı varsayılanı korunur; yalnız konsol uyarısı çıkar.
    }
}
