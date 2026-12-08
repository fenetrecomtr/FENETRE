{{--
    Klavye tuşu. Kullanım: <x-ui.kbd>Esc</x-ui.kbd> · <x-ui.kbd :keys="['Ctrl', 'K']" />
    Props: keys  verilirse her tuş ayrı <kbd> olur ve tek grup içinde gösterilir (kısayol gösterimi). Öğe düz metin ya da
                 ['label' => 'Ctrl', 'attributes' => ['data-ui-command-mod' => true]] biçiminde (tuşa özel nitelik) olabilir.
--}}
@props([
    'keys' => [],
])

@if ($keys !== [])
    <span {{ $attributes->merge(['class' => 'ui-kbd-group']) }}>
        @foreach ($keys as $key)
            @php
                $key = is_array($key) ? $key : ['label' => $key];
            @endphp
            @unless ($loop->first)
                {{-- Ekran okuyucuya "Ctrl artı K" (kısayol) okunur; görselde yalnız boşluk vardır. --}}
                <span class="ui-sr-only">+</span>
            @endunless
            <kbd {{ (new \Illuminate\View\ComponentAttributeBag($key['attributes'] ?? []))->merge(['class' => 'ui-kbd']) }}>{{ $key['label'] }}</kbd>
        @endforeach
    </span>
@else
    <kbd {{ $attributes->merge(['class' => 'ui-kbd']) }}>{{ $slot }}</kbd>
@endif
