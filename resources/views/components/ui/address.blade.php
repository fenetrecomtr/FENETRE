{{--
    Adres metni: satır sonları `<br>` olur, değer her zaman kaçışlanır. Adresin tek çizim yolu budur.
    Kullanım: <x-ui.address :value="$contact['address']" />   <x-ui.address as="span" :value="$address" />
    Props: value  çok satırlı adres metni (zorunlu); as  address (varsayılan, anlamsal `<address>`) | span (zaten `<address>` içindeyken)
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props(['value', 'as' => 'address'])

@php
    $tag = PrimitiveVariants::option('address.as', $as);
    $lines = preg_split('/\R/u', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY) ?: [];
@endphp

<{{ $tag }} {{ $attributes }}>
    @foreach ($lines as $line)
        {{ trim($line) }}@if (! $loop->last)<br>@endif
    @endforeach
</{{ $tag }}>
