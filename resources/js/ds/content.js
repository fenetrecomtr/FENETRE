/**
 * İçerik sayfası (yasal sayfa vb.) için Alpine kayıtları.
 * Alpine CSP derlemesi: satır içi ifade yok; bileşenler Alpine.data ile adlandırılıp kaydedilir.
 *
 * @param {import('alpinejs').Alpine} Alpine
 */
export default function register(Alpine) {
    /*
     * Yazdır düğmesi (yasal sayfa): tarayıcı yazdırma penceresini açar. Betik gerektirdiği için düğme JS yokken
     * gizlidir; JS gelince görünür olur.
     */
    Alpine.data('printTrigger', () => ({
        init() {
            this.$root.hidden = false;
        },

        print() {
            window.print();
        },
    }));
}
