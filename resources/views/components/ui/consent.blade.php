{{--
    Rıza onay kutusu: kutu + etiket (slot; bağlantılar `x-ui.link`) + hata satırı. Form, ödeme ve destek formları aynı bileşeni kullanır.
    Kullanım: <x-ui.consent name="consent" :error="$error" error-id="form-consent-error" :checked="$checked">Metni <x-ui.link :href="$policyHref">okudum</x-ui.link></x-ui.consent>
    Props: required  rıza zorunlu mu (varsayılan evet; bülten/pazarlama izni gibi isteğe bağlı rıza için false); name  alan adı (verilirse değer 1 gönderilir; Livewire'de `wire:model` ile verilir ve alan adı yoktur); id  kutu kimliği; checked  işaretli mi;
           error  hata iletisi (boşsa gösterilmez); errorId  hata satırı kimliği (kutu `aria-describedby` ile ona bağlanır)
    Ek nitelikler (örn. wire:model) onay kutusuna aktarılır.
--}}
@props([
    'name' => null,
    'id' => null,
    'checked' => false,
    'error' => null,
    'errorId' => null,
    'required' => true,
])

@php
    $hasError = filled($error);
@endphp

<div>
    <x-ui.checkbox
        :name="$name"
        :id="$id"
        :value="$name ? '1' : null"
        :checked="$checked"
        :invalid="$hasError"
        :aria-describedby="$hasError ? $errorId : null"
        :required="$required"
        {{ $attributes }}
    >{{ $slot }}</x-ui.checkbox>

    @if ($hasError)
        <x-ui.field-error :id="$errorId">{{ $error }}</x-ui.field-error>
    @endif
</div>
