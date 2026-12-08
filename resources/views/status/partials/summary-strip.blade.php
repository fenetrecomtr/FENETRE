{{--
    Özet şeridi: durum başına bileşen sayısı. Her kutu renk + ikon + ad + sayıdır; sıfır olanlar da görünür (şerit yapısı sabit kalır).
    Tasarım sisteminin stat grubu ve kartıdır; durum rengi `tone`, sönük sıfır durumu `dimmed` ile verilir.
    Değişken: $strip (list of {label, variant, icon, count}).
--}}
<x-ui.stat.group :columns="5" role="group" aria-label="{{ __('site_support_status.status.strip.label') }}">
    @foreach ($strip as $item)
        <x-ui.stat variant="card" :tone="$item['variant']" :dimmed="$item['count'] === 0" :label="$item['label']" :value="$item['count']" :icon="$item['icon']" />
    @endforeach
</x-ui.stat.group>
