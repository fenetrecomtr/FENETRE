{{--
    Collapsible: tek bölümlük aç/kapa alanı. Yerel <details>/<summary>: JS'siz çalışır, klavye (Enter/Space) ve
    ekran okuyucu desteği tarayıcıdan gelir; yükseklik geçişi destekleyen tarayıcılarda yumuşaktır.
    Kullanım:  <x-ui.collapsible :open="false"> <x-slot:trigger>Ayrıntıları Göster</x-slot:trigger> İçerik </x-ui.collapsible>
    Props:     open   true ise başlangıçta açık
               group  aynı group değerine sahip collapsible'lar birlikte tek açık kalır (yerel özel grup davranışı)
    Slotlar:   trigger (başlık satırı), varsayılan = içerik
--}}
@props([
    'open' => false,
    'group' => null,
])

<details {{ $attributes->class(['ui-collapsible']) }} @if ($open) open @endif @if (filled($group)) name="{{ $group }}" @endif>
    <summary class="ui-collapsible-trigger chrome hit-area">
        <span class="ui-collapsible-label">{{ $trigger }}</span>
        <x-ui.icon name="chevron-down" size="sm" class="ui-collapsible-chevron" />
    </summary>
    <div class="ui-collapsible-content">{{ $slot }}</div>
</details>
