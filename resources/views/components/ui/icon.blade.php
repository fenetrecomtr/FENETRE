{{--
    Heroicons sarmalayıcısı: sitedeki TEK ikon yolu. Emoji ve başka ikon seti kullanılmaz.

    Kullanım:  <x-ui.icon name="arrow-right" />
               <x-ui.icon name="x-mark" size="lg" label="{{ __('ds.close') }}" />
    Props:     name     Heroicons adı (zorunlu), örn. "chevron-down"
               variant  o = outline (varsayılan) | s = solid | m = mini | c = micro
                        KURAL: arayüz outline kullanır (çizgi kalınlığı tek token'dan: --icon-stroke); aynı ikon her bileşende aynı görünür.
                        solid yalnız iki yerde kullanılır: dolu gövdeli yer tutucu glif (avatar siluet) ve gezinti bileşenlerinde (sekme çubuğu,
                        kenar çubuğu) ETKİN öğenin dolu sürümü; etkin olmayan öğe outline kalır. mini/micro bileşenlerde kullanılmaz.
               size     xs 12px | sm 14px | md 16px (varsayılan) | lg 18px; değerler tokens.css'teki --icon-* değerleridir
               label    verilirse ikon anlamlıdır (role="img" + aria-label); verilmezse dekoratiftir (aria-hidden)
               optional true ise bulunamayan ikon hata vermez, sessizce boş kalır (panelden gelen ikon adları için)

    ---------------------------------------------------------------------------------------------------------------
    BİLEŞEN YAZIM SÖZLEŞMESİ (resources/views/components/ui/** için; bu klasörde .md dosyası bulunmaz)
    ---------------------------------------------------------------------------------------------------------------
    1. Anonim Blade bileşeni: @props ile `variant` ve `size` bildirilir, kalan her şey `$attributes->merge()` ile köke akar.
    2. Kök öğe `ui-<bileşen>` sınıfını ve `data-variant`, `data-size` (gerekirse `data-state`) niteliklerini taşır;
       parçalar `ui-<bileşen>-<parça>` adını alır. Stil `resources/css/ds/components/<grup>.css` içindedir (@layer components),
       satır içi `style` ve sabit px/hex yazılmaz: yalnız token (`var(--...)`) ve Tailwind yardımcıları.
    3. Boyut ölçeği tokens.css'teki tek kaynaktan gelir: yazı xs/sm/base/lg/xl/2xl (12-20px), kontrol sm/md/lg (28/32/36px),
       ikon xs/sm/md/lg (12/14/16/18px). Responsive font-size, vw/vh, clamp ve `text-[..px]` gibi keyfi değerler YASAK.
    4. Etkileşimli öğe: gerçek `<button>`/`<a>` kullanılır; görsel boyut küçük kalır, dokunma alanı `hit-area` yardımcısıyla
       44x44'e tamamlanır; odak halkası tabandan gelir (`:focus-visible`), kapatılmaz. Basılı geri bildirim için `press`.
    5. Erişilebilirlik: uygun rol/aria nitelikleri, klavye (Enter/Space/Esc/ok tuşları), anlamlı `label`. Dekoratif ikon aria-hidden.
    6. JS'siz çalışır: içerik ve temel etkileşim (details/summary, bağlantı, form) JS olmadan tamdır; Alpine yalnız iyileştirir
       (CSP derlemesi: `x-data="ad"` + `Alpine.data('ad', ...)`; satır içi ifade yok) ve `resources/js/ds/<grup>.js` içinde kaydedilir.
    7. Metin sabit yazılmaz: `lang/*/ds.php` dosyasından çeviri yardımcısıyla gelir ya da slot/prop olur. Marka, alan adı ve proje adı literali yasak.
    8. Açık tema yalnız: koyu tema varyantı ve renk şeması medya sorgusu yoktur. Her yerde aynı ölçek: ekran genişliğine göre boyut değişmez
       (yerleşim — sütun sayısı, menü biçimi — değişebilir).
--}}
@props([
    'name',
    'variant' => 'o',
    'size' => 'md',
    'label' => null,
    'optional' => false,
])

@php
    // Heroicons ailesi: o (outline), s (solid), m (mini, 20px), c (micro, 16px).
    $contract = \App\Support\DesignSystem\PrimitiveVariants::for('icon');
    $variant = $contract->variant($variant);
    $size = $contract->size($size);
    $labelled = filled($label);
    $accessibility = $labelled ? ['role' => 'img', 'aria-label' => $label] : ['focusable' => 'false'];
    // Blade Icons nitelik değerlerini kaçışsız basar; çağırandan gelen her metin (label, class, title ...) burada kaçışlanır.
    $escape = static fn (array $values): array => array_map(static fn (mixed $value): mixed => is_string($value) ? e($value) : $value, $values);
    $markup = '';

    try {
        $markup = svg("heroicon-{$variant}-{$name}", e(trim('ui-icon '.$attributes->get('class'))), $escape(array_merge($accessibility, ['data-size' => $size], $attributes->except('class')->getAttributes())))->toHtml();
    } catch (\BladeUI\Icons\Exceptions\SvgNotFound $exception) {
        throw_unless($optional, $exception);
    }

    // Heroicons dosyaları kendi içinde aria-hidden taşır; yinelenen/çakışan nitelik geçersiz HTML olacağından
    // açılış etiketindeki tüm aria-hidden temizlenir, dekoratif ikona tek bir tane yazılır.
    $markup = preg_replace_callback('/^<svg\b[^>]*>/', static function (array $match) use ($labelled): string {
        $tag = preg_replace('/\saria-hidden="[^"]*"/', '', $match[0]);

        return $labelled ? $tag : preg_replace('/^<svg\b/', '<svg aria-hidden="true"', $tag);
    }, $markup) ?? $markup;
@endphp

{!! $markup !!}
