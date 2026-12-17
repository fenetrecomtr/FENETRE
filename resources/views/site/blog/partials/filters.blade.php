{{--
    Blog kategori çipleri: "Tümü" ve yazısı olan kategoriler (yazı sayısıyla); seçili çip yumuşak dolgulu.
    Veri: $filters (`ListingView`) [label (null = "Tümü"), href, count, current]; boşsa hiçbir şey basılmaz.
--}}
@if ($filters !== [])
    <x-ui.chip-group :label="__('site_blog.filters.label')">
        @foreach ($filters as $chip)
            <x-ui.chip :href="$chip['href']" :current="$chip['current']" :variant="$chip['current'] ? 'soft' : 'outline'">
                {{ $chip['label'] ?? __('site_blog.filters.all') }}
                @if ($chip['count'] !== null)
                    <span class="ui-chip-count">{{ $chip['count'] }}</span>
                @endif
            </x-ui.chip>
        @endforeach
    </x-ui.chip-group>
@endif
