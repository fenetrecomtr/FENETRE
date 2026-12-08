{{--
    Ürün özellik sayfaları: ürün merkezi sayfasının altındaki yayımlı özellik sayfalarına bağlantı listesi.
    Veri: $assets, $uid, $items ([title, description, href]).
--}}
{!! $assets !!}
<section class="ui-band" aria-labelledby="{{ $uid }}-title">
    <div class="ui-container ui-stack">
        <x-ui.section-head :id="$uid.'-title'" :title="__('site_catalog.hub.features_title')" :description="__('site_catalog.hub.features_intro')" />

        <x-ui.list variant="boxed" class="ui-reading">
            @foreach ($items as $item)
                <x-ui.list.item :title="$item['title']" :description="$item['description']" :href="$item['href']" />
            @endforeach
        </x-ui.list>
    </div>
</section>
