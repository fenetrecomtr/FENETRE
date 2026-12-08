{{--
    Gezinti ikonu: Heroicons'tan yalnız dekoratif ikon basar. Ad dışarıdan (panelden düzenlenen menü verisi) geldiği için
    bulunamayan ikon hata vermez, sessizce boş kalır; bileşen sayfayı bozmaz.

    Props: name (Heroicons adı, boşsa hiçbir şey basılmaz) · variant o|s|m|c (varsayılan o) · size sm|md|lg (varsayılan md)
--}}
@props([
    'name' => null,
    'variant' => 'o',
    'size' => 'md',
])

@if (filled($name))
    <x-ui.icon :name="$name" :variant="$variant" :size="$size" :optional="true" :class="$attributes->get('class')" />
@endif
