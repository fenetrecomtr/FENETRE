{{--
    Bağlantı kartları: alt sayfalar, ilgili özellik sayfaları. Her kart bütünüyle tıklanır bağlantıdır.
    Değişkenler: $heading (bölüm başlığı), $links (title, summary, href).
--}}
@if (count($links) > 0)
    @php($headingId = 'links-'.\Illuminate\Support\Str::slug($heading))

    <section class="ui-container ui-content-links" aria-labelledby="{{ $headingId }}">
        <x-ui.heading id="{{ $headingId }}" level="2" class="ui-content-links-title">{{ $heading }}</x-ui.heading>
        <ul class="ui-content-links-list">
            @foreach ($links as $link)
                <li>
                    <x-ui.card :href="$link['href']" variant="outline" size="sm">
                        <x-ui.card.header>
                            <x-ui.card.title as="h3">{{ $link['title'] }}</x-ui.card.title>
                            @if ($link['summary'] !== '')
                                <x-ui.card.description>{{ $link['summary'] }}</x-ui.card.description>
                            @endif
                        </x-ui.card.header>
                    </x-ui.card>
                </li>
            @endforeach
        </ul>
    </section>
@endif
