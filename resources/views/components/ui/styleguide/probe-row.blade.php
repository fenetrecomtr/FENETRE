{{--
    Ölçek kanıtı satırı: örnek öğe (slot) + beklenen değer + ölçülen değer + durum. Ölçümü resources/js/ds/styleguide.js yapar;
    JS yokken "ölçülen" ve "durum" hücreleri tire kalır, beklenen değer sunucudan tam gelir.
    Slot içindeki ölçülecek öğe şu nitelikleri taşır:
        data-sg-probe                 ölçüm hedefi işareti
        data-sg-props                 virgülle ayrılmış CSS özellikleri (font-size,line-height)
        data-sg-expect                virgülle ayrılmış beklenen değerler (token'dan), sırası özelliklerle aynı
        data-sg-expect-rem            (isteğe bağlı) rem cinsinden beklenen değerler; tarayıcı yazı tercihiyle çarpılıp ölçülenle karşılaştırılır
        data-sg-min / data-sg-min-rem (isteğe bağlı) beklenen değer yerine alt sınır (piksel / rem)
        data-sg-pseudo                (isteğe bağlı) ölçülecek sahte öğe (::after)
        data-sg-target="root"         (isteğe bağlı) öğe yerine <html> ölçülür
    Props: expected  görünen beklenen değer metni
           label     (isteğe bağlı) öğenin adı ("Düğme sm"): ekran okuyucu ve görsel tabloda satırı tanıtır
           visual    true ise "görsel boyut" sütunu da basılır (dokunma alanı tablosu)
--}}
@props(['expected', 'label' => null, 'visual' => false])

<x-ui.table.row data-sg-row>
    <x-ui.table.cell :label="__('ds_styleguide.scale.element')">
        @if (filled($label))
            <span class="sg-probe-label">{{ $label }}</span>
        @endif
        {{ $slot }}
    </x-ui.table.cell>
    @if ($visual)
        <x-ui.table.cell :label="__('ds_styleguide.scale.visual')"><span data-sg-visual>—</span></x-ui.table.cell>
    @endif
    <x-ui.table.cell :label="__('ds_styleguide.scale.expected')">{{ $expected }}</x-ui.table.cell>
    <x-ui.table.cell :label="__('ds_styleguide.scale.measured')"><span data-sg-measured>—</span></x-ui.table.cell>
    <x-ui.table.cell :label="__('ds_styleguide.scale.status')">
        <span data-sg-status data-sg-pass="{{ __('ds_styleguide.scale.pass') }}" data-sg-fail="{{ __('ds_styleguide.scale.fail') }}">—</span>
    </x-ui.table.cell>
</x-ui.table.row>
