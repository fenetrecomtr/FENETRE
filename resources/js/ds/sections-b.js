/**
 * Section düzenleri (B grubu) için Alpine kayıtları.
 * Alpine CSP derlemesi: satır içi ifade yok; bileşenler Alpine.data ile adlandırılıp kaydedilir.
 *
 * Tüm section'lar JS'siz tam çalışır; buradaki kayıtlar yalnız iyileştirmedir.
 *
 * @param {import('alpinejs').Alpine} Alpine
 */
export default function register(Alpine) {
    /*
     * Kaydırma şeridi (vaka şeridi, ekran görüntüsü galerisi): kaydırma alanı JS'siz klavye ve dokunmayla kayar. JS varsa önceki/sonraki düğmeleri
     * görünür olur ve her basışta görünür genişliğin yaklaşık %80'i kadar kaydırır. Düğmeler yalnız gerçekten
     * kaydırılacak bir şey varken görünür; başta "önceki", sonda "sonraki" devre dışı kalır.
     */
    Alpine.data('scrollStrip', () => ({
        /** Taşma ve uç durumu hesabında kabul edilen en çok piksel sapması (alt piksel yuvarlamaları). */
        tolerance: 4,

        /** Bekleyen kare isteği; kaydırma ve yeniden boyutlandırma olayları kare başına tek hesapta birleşir. */
        frame: 0,

        init() {
            this.sync();
        },

        destroy() {
            cancelAnimationFrame(this.frame);
        },

        /** Düzen okumasını bir sonraki kareye erteler; art arda gelen olaylar tek okumada toplanır. */
        update() {
            if (this.frame) return;

            this.frame = requestAnimationFrame(() => {
                this.frame = 0;
                this.sync();
            });
        },

        previous() {
            this.scrollByPage(-1);
        },

        next() {
            this.scrollByPage(1);
        },

        /** Yön: -1 geri, 1 ileri. Hareket azaltma tercihi olan kullanıcıda kaydırma anlıktır. */
        scrollByPage(direction) {
            const viewport = this.$refs.viewport;
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            viewport.scrollBy({
                left: direction * viewport.clientWidth * 0.8,
                behavior: reduceMotion ? 'auto' : 'smooth',
            });
        },

        /** Gezinme düğmelerinin görünürlüğünü ve devre dışı durumunu kaydırma konumuna göre günceller. */
        sync() {
            const { viewport, nav, previousButton, nextButton } = this.$refs;
            const maxScroll = viewport.scrollWidth - viewport.clientWidth;
            const position = Math.abs(viewport.scrollLeft);
            const previousDisabled = position <= this.tolerance;
            const nextDisabled = position >= maxScroll - this.tolerance;

            // Gizlilik `hidden` ile değil `visibility` ile verilir: düğmeler yer tutar, açılışta başlık satırı sıçramaz.
            nav.dataset.visible = maxScroll > this.tolerance ? 'true' : 'false';

            // Önce etkinleşecek düğmeler açılır; odak, kapanacak düğmedeyse karşı düğmeye (o da kapanıyorsa kaydırma alanına)
            // taşınır. Aksi halde tarayıcı odağı <body>'ye düşürür ve klavye kullanıcısı yerini kaybeder (WCAG 2.4.3).
            if (!previousDisabled) previousButton.disabled = false;
            if (!nextDisabled) nextButton.disabled = false;

            if (document.activeElement === nextButton && nextDisabled) {
                (previousDisabled ? viewport : previousButton).focus();
            } else if (document.activeElement === previousButton && previousDisabled) {
                (nextDisabled ? viewport : nextButton).focus();
            }

            previousButton.disabled = previousDisabled;
            nextButton.disabled = nextDisabled;
        },
    }));
}
