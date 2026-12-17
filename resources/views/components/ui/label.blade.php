{{--
    Form etiketi. Kullanım: <x-ui.label for="eposta" required>E-posta</x-ui.label>
    Props: for denetimin id'si; required kırmızı yıldız işareti (yalnız görsel; zorunluluğu denetimdeki `required` niteliği bildirir — `x-ui.field required` bunu input/textarea/select'e kendisi indirir);
           optional "İsteğe bağlı" notu ekler; visuallyHidden görselden gizler, ekran okuyucuya açık bırakır (etiket yine yazılır); as label (varsayılan) | legend (<fieldset> başlığı; `for` yazılmaz).
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'for' => null,
    'required' => false,
    'optional' => false,
    'visuallyHidden' => false,
    'as' => 'label',
])

@php
    $tag = PrimitiveVariants::option('label.as', $as);
@endphp

<{{ $tag }} {{ $attributes->merge(['class' => 'ui-label', 'for' => $tag === 'label' ? $for : null, 'data-visually-hidden' => $visuallyHidden ? '' : null]) }}>
    <span>{{ $slot }}</span>
    @if ($required)
        <span class="ui-label-mark" aria-hidden="true">*</span>
    @elseif ($optional)
        <span class="ui-label-optional">({{ __('ds.optional') }})</span>
    @endif
</{{ $tag }}>
