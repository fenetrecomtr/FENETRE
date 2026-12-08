import { watchAutoCaptcha } from './captcha.js';

/**
 * Form bileşenlerinin Alpine kayıtları (yalnız iyileştirme; formlar JS'siz de tam çalışır): hata özeti odağı, bot doğrulama
 * yüklenme denetimi, dosya yükleme ve karakter sayacı. Görünen metinlerin tamamı sunucunun bastığı veri niteliklerinden gelir.
 */

/** Yazma durduktan sonra ekran okuyucu duyurusuna kadar beklenen süre (ms). */
const ANNOUNCE_DELAY_MS = 1200;

/** Yükleme durumu her yüzde adımında değil, bu basamaklarda duyurulur. */
const PROGRESS_STEP = 25;

/** Kalan karakter bu orana inince sayaç "yaklaşıyor" durumuna geçer. */
const NEAR_LIMIT_RATIO = 0.1;

/** Belge düzeyi bırakma engelinin bir kez kurulduğunu tutar. */
let dropGuardInstalled = false;

/**
 * `accept` listesi (".pdf", "image/*", "image/png") dosyayı kabul ediyor mu? Liste boşsa her dosya kabul edilir.
 *
 * @param {File} file
 * @param {string} accept
 */
const isAccepted = (file, accept) => {
    const rules = accept.split(',').map((rule) => rule.trim().toLowerCase()).filter(Boolean);

    return rules.length === 0 || rules.some((rule) => (rule.startsWith('.')
        ? file.name.toLowerCase().endsWith(rule)
        : rule.endsWith('/*') ? file.type.toLowerCase().startsWith(rule.slice(0, -1)) : file.type.toLowerCase() === rule));
};

/** Bırakma bölgesi dışına bırakılan dosyayı tarayıcı sayfada açmasın (yanlışlıkla gezinme ve form kaybı). */
const guardStrayDrops = () => {
    if (dropGuardInstalled) {
        return;
    }

    dropGuardInstalled = true;

    ['dragover', 'drop'].forEach((type) => {
        window.addEventListener(type, (event) => {
            if (event.dataTransfer?.types.includes('Files') && !event.target.closest?.('.ui-file-upload-zone')) {
                event.preventDefault();
            }
        });
    });
};

/** Belge başlığının ön eksiz hali (Livewire sayfasında ön ek takılıp çıkarılır). */
let baseTitle = null;

/** Görünür bir canlı hata özeti varsa belge başlığı "Hata:" ön eki alır; kalmadıysa eski haline döner. */
const syncTitle = () => {
    const summary = document.querySelector('.ui-error-summary[data-title-prefix]:not([hidden])');

    if (summary) {
        baseTitle ??= document.title;
        document.title = `${summary.dataset.titlePrefix} ${baseTitle}`;
    } else if (baseTitle !== null) {
        document.title = baseTitle;
        baseTitle = null;
    }
};

/** Özet bağlantısının hedefi: denetimin kendisi ya da (grup/alan kimliğiyse) içindeki ilk denetim. */
const focusField = (id) => {
    const target = document.getElementById(id);
    const control = target?.matches('input, select, textarea, button') ? target : target?.querySelector('input, select, textarea, button');

    if (!control) {
        return false;
    }

    control.closest('.ui-field, .ui-choice, fieldset')?.scrollIntoView({ block: 'center' });
    control.focus({ preventScroll: true });

    return true;
};

/** @param {import('alpinejs').Alpine} Alpine */
export default function registerForms(Alpine) {
    /*
     * Hata özeti: sunucu çiziminde sayfa yüklenince odağı alır. Livewire formunda (`data-error-attempt`) odak yalnız başarısız
     * gönderim sayacı artınca taşınır; canlı doğrulama odağı çalmaz. Bağlantılar alanı odaklar.
     */
    Alpine.data('uiErrorSummary', () => ({
        observer: null,

        init() {
            const root = this.$el;

            root.addEventListener('click', (event) => {
                const link = event.target.closest('a[href^="#"]');

                if (link && focusField(link.getAttribute('href').slice(1))) {
                    event.preventDefault();
                }
            });

            if (!root.hasAttribute('data-error-attempt')) {
                requestAnimationFrame(() => root.focus());

                return;
            }

            let seen = Number(root.dataset.errorAttempt);

            this.observer = new MutationObserver(() => {
                const attempt = Number(root.dataset.errorAttempt);

                if (attempt > seen && !root.hidden) {
                    requestAnimationFrame(() => root.focus());
                }

                seen = attempt;
                syncTitle();
            });
            this.observer.observe(root, { attributes: true, attributeFilter: ['data-error-attempt', 'hidden'] });
        },

        destroy() {
            this.observer?.disconnect();
            queueMicrotask(syncTitle);
        },
    }));

    /* Otomatik kipli bot doğrulaması: betik yüklenemediyse ileti gösterilir. */
    Alpine.data('uiCaptcha', () => ({
        init() {
            watchAutoCaptcha(this.$el);
        },
    }));

    /*
     * Dosya yükleme: dile uygun tetikleyici ve sürükle-bırak açılır (`data-enhanced`), Livewire yükleme olayları ilerleme çubuğu
     * ve canlı durum metnine yazılır. Dosyalar her zaman yerel girdiye verilir; yüklemeyi `wire:model` yapar.
     */
    Alpine.data('uiFileUpload', () => ({
        init() {
            const root = this.$el;
            const input = root.querySelector('input[type="file"]');
            const zone = root.querySelector('.ui-file-upload-zone');
            const bar = root.querySelector('.ui-file-upload-progress');
            const status = root.querySelector('.ui-file-upload-status');
            let step = -1;

            const say = (text, failed = false) => {
                status.textContent = text;
                status.toggleAttribute('data-failed', failed);
            };

            const progress = (value) => {
                bar.value = value;

                const reached = Math.floor(value / PROGRESS_STEP);

                if (reached !== step) {
                    step = reached;
                    say(root.dataset.textUploading.replace(':percent', String(reached * PROGRESS_STEP)));
                }
            };

            root.dataset.enhanced = 'true';
            guardStrayDrops();

            root.addEventListener('livewire-upload-start', () => {
                step = -1;
                bar.hidden = false;
                progress(0);
            });
            root.addEventListener('livewire-upload-progress', (event) => progress(event.detail.progress));
            root.addEventListener('livewire-upload-finish', () => {
                bar.hidden = true;
                say(root.dataset.textDone);
            });
            root.addEventListener('livewire-upload-error', () => {
                bar.hidden = true;
                say(root.dataset.textFailed, true);
            });
            root.addEventListener('livewire-upload-cancel', () => {
                bar.hidden = true;
                say('');
            });

            zone.addEventListener('dragover', (event) => {
                if (input.disabled || !event.dataTransfer?.types.includes('Files')) {
                    return;
                }

                event.preventDefault();
                root.dataset.dragging = 'true';
            });
            zone.addEventListener('dragleave', (event) => {
                if (!zone.contains(event.relatedTarget)) {
                    delete root.dataset.dragging;
                }
            });
            zone.addEventListener('drop', (event) => {
                event.preventDefault();
                delete root.dataset.dragging;

                const dropped = [...(event.dataTransfer?.files ?? [])];

                if (input.disabled || dropped.length === 0) {
                    return;
                }

                // Seçiciyle aynı kurallar: `accept` dışındakiler ve tek dosyalık girdide fazlalık reddedilir ve duyurulur.
                const matching = dropped.filter((file) => isAccepted(file, input.accept));
                const kept = input.multiple ? matching : matching.slice(0, 1);
                const rejected = dropped.filter((file) => !kept.includes(file));
                const transfer = new DataTransfer();

                kept.forEach((file) => transfer.items.add(file));

                if (rejected.length > 0) {
                    say(root.dataset.textRejected.replace(':names', rejected.map((file) => file.name).join(', ')), true);
                }

                if (kept.length > 0) {
                    input.files = transfer.files;
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        },
    }));

    /*
     * Karakter sayacı: sunucunun bastığı sınır metni kalan karakter sayısına döner; ekran okuyucuya yalnız yazma durunca duyurulur.
     */
    Alpine.data('uiCharacterCount', () => ({
        timer: null,
        release: null,

        init() {
            const root = this.$el;
            const area = root.querySelector('textarea');
            const text = root.querySelector('.ui-character-count-text');
            const announcer = root.querySelector('[data-count-announcer]');
            const format = new Intl.NumberFormat(document.documentElement.lang || undefined);
            const message = () => root.dataset.textRemaining.replace(':count', format.format(Math.max(0, area.maxLength - area.value.length)));
            const update = () => {
                const remaining = area.maxLength - area.value.length;

                text.textContent = message();
                text.dataset.state = remaining <= 0 ? 'over' : (remaining <= area.maxLength * NEAR_LIMIT_RATIO ? 'near' : '');
            };

            // Sınırı aşan yapıştırma tarayıcıca sessizce kısaltılır: sonucu duyur.
            area.addEventListener('paste', (event) => {
                const room = area.maxLength - (area.value.length - (area.selectionEnd - area.selectionStart));

                if ((event.clipboardData?.getData('text') ?? '').length > room) {
                    announcer.textContent = root.dataset.textTruncated;
                }
            });

            area.addEventListener('input', () => {
                update();
                clearTimeout(this.timer);
                this.timer = setTimeout(() => {
                    announcer.textContent = message();
                }, ANNOUNCE_DELAY_MS);
            });

            // Livewire alanı sunucudan boşaltabilir (gönderim sonrası): değer `input` olayı üretmeden değişir.
            this.release = window.Livewire?.hook('morphed', () => setTimeout(update, 0)) ?? null;

            update();
        },

        destroy() {
            clearTimeout(this.timer);
            this.release?.();
        },
    }));
}
