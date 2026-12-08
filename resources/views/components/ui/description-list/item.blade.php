{{-- Tanım listesi satırı: `term` (dt) + slot (dd). Props: term (zorunlu). Slot boşsa değer yerine kısa çizgi çizilir ve ekran okuyucuya "Belirtilmemiş" okunur. --}}
@props(['term'])

<div {{ $attributes->merge(['class' => 'ui-dl-item']) }}>
    <dt class="ui-dl-term">{{ $term }}</dt>
    <dd class="ui-dl-detail">@if ($slot->isEmpty())<span class="ui-dl-empty" aria-hidden="true">&ndash;</span><span class="ui-sr-only">{{ __('ds_data.value_empty') }}</span>@else{{ $slot }}@endif</dd>
</div>
