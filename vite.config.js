import { existsSync, readdirSync } from 'node:fs';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

/**
 * `resources/{js,css}/entries/` altındaki her dosya ayrı bir derleme girişidir (yeni arayüz paketleri vb.);
 * yeni bir paket eklemek için bu yapılandırmayı değiştirmek gerekmez.
 * Dizin yoksa boş sayılır; `_` ile başlayan dosyalar (yarım/ortak parçalar) giriş sayılmaz.
 */
const entries = ['resources/js/entries', 'resources/css/entries'].flatMap((directory) =>
    existsSync(directory)
        ? readdirSync(directory)
              .filter((file) => /^[^_].*\.(js|css)$/.test(file))
              .map((file) => `${directory}/${file}`)
        : [],
);

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/panel.js',
                'resources/css/filament/admin/theme.css',
                ...entries,
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        // ERP ile çakışmaması için ayrı Vite portu (ERP varsayılan portu kullanır).
        port: 5183,
        strictPort: true,
        // Tarayıcılar CSP kaynak listesindeki IPv6 adresini (`[::1]`) tutarsız eşler; sabit `localhost` kullanılır.
        // `origin` verilmez: Laravel eklentisi verilen `origin`i tek izinli CORS kökeni yapar ve panel (`:1113`) engellenir.
        host: 'localhost',
        // Laravel eklentisi `publicDir` kapatır; `fonts.css` kök göreli (`/fonts/...`) adres yazar ve Vite kökeninde
        // 404 verirdi (geliştirmede yedek yazı tipiyle görünüm). Statik yazı tipleri uygulama sunucusundan alınır.
        proxy: {
            '/fonts': { target: 'http://localhost:1113', changeOrigin: false },
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
