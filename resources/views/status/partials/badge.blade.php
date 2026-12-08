{{--
    Durum rozeti: renk yanında ikon ve metin her zaman birlikte gelir (durum yalnız renkle anlatılmaz).
    Değişken: $status {label, variant, icon} (`StatusPagePresenter::badge()`).
--}}
<x-ui.badge :variant="$status['variant']" :icon="$status['icon']">{{ $status['label'] }}</x-ui.badge>
