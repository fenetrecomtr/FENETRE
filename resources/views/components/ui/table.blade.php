{{--
    Tablo: yatay kaydırılabilir kapsayıcı + gerçek <table>. Alt bileşenler: table.header (thead), table.body, table.footer, table.row,
    table.head (th; sıralanabilir), table.cell (td/th), table.caption, table.empty.
    Props:  variant     default (çerçeveli) | striped (zebra) | plain (çerçevesiz)
            size        sm | md (hücre iç boşluğu)
            responsive  scroll (dar ekranda yatay kaydırma) | stack (dar ekranda satır = kart; hücreler `label` taşımalıdır)
            label       kaydırma bölgesinin adı (ekran okuyucu). `scroll` kipinde kapsayıcı `region` olur (odaklanabilir kaydırma bölgesi adlı olmalıdır);
                        `stack` kipinde `group` olur (landmark gürültüsü üretmez). Tablonun kendi adı `caption`dır; ikisi aynı metin olmamalıdır.
            stickyHeader  başlık satırı kaydırma kabının üstünde sabit kalır (kap `--table-max-h` ile sınırlı yükseklikte dikey kayar)
            busy        içerik yenileniyor: tablo kabına `aria-busy` yazılır (iskelet satırları `table.loading`)
    `scroll` kipinde kapsayıcı SSR'de odaklanabilirdir (tabindex=0; JS'siz de okla kaydırılabilir); Alpine `uiTableScroll` içerik taşmıyorsa
    tabindex'i kaldırır, böylece taşmayan tablo fazladan Tab durağı üretmez. `stack` kipi dar ekranda Tab durağı üretmez; geniş ekranda
    (tablo gibi çizilir) taşarsa aynı kural uygulanır. `stack` kipinde `display: block` bazı tarayıcılarda tablo anlamını düşürebildiğinden
    tablo öğelerine açık ARIA rolleri yazılır (`@aware` ile alt bileşenler kipi bilir).
    Sayı, para ve yüzde değerleri çağıran tarafından `Illuminate\Support\Number` ile yerel biçimlenir (`Number::format($n, 2, locale: app()->getLocale())`).
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'variant' => 'default',
    'size' => 'md',
    'responsive' => 'scroll',
    'label' => null,
    'stickyHeader' => false,
    'busy' => false,
])

@php
    $variant = DataVariants::for('table')->variant($variant);
    $size = DataVariants::for('table')->size($size);
    $responsive = DataVariants::option('table.responsive', $responsive);
@endphp

<div {{ $attributes->merge(['class' => 'ui-table', 'data-variant' => $variant, 'data-size' => $size, 'data-responsive' => $responsive, 'data-sticky' => $stickyHeader ? 'header' : null, 'aria-busy' => $busy ? 'true' : null, 'x-data' => 'uiTableScroll']) }} @if (filled($label)) role="{{ $responsive === 'scroll' ? 'region' : 'group' }}" aria-label="{{ $label }}" @endif @if ($responsive === 'scroll') tabindex="0" @endif>
    <table class="ui-table-grid" @if ($responsive === 'stack') role="table" @endif>{{ $slot }}</table>
</div>
