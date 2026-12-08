{{--
    Bal tuzağı: insanın görmediği ve doldurmadığı alan; botlar doldurur ve istek reddedilir. Ekran okuyucudan ve sekme sırasından
    gizlidir (`display:none` botlarca atlanır, bu yüzden görsel olarak gizlenir). Livewire için `wire:model` doğrudan verilir.
    Kullanım: <x-ui.honeypot name="website" :label="__('...trap')" />
    Props: name   alan adı (Livewire'de verilmez); label  gizli etiket metni (dilden gelir)
--}}
@props([
    'name' => null,
    'label',
])

<div class="ui-sr-only" aria-hidden="true">
    {{-- Parola yöneticileri ve otomatik doldurucular bu alanı doldurmasın (gerçek kullanıcı reddedilmesin). --}}
    <label>{{ $label }} <input type="text" @if ($name) name="{{ $name }}" @endif tabindex="-1" autocomplete="off" data-lpignore="true" data-1p-ignore data-bwignore="true" {{ $attributes }}></label>
</div>
