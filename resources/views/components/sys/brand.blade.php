{{--
    Sistem yüzeyi marka satırı: site simgesi + ad (çevrimdışı sayfa). Simge ve ad kurulum ayarlarından gelir; bkz. `x-sys.button`.
    Kullanım: <x-sys.brand :icon="$iconUrl" :name="$siteName" />
--}}
@props(['icon', 'name'])

<p class="sys-brand"><img src="{{ $icon }}" alt="" width="20" height="20" decoding="async"> {{ $name }}</p>
