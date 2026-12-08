{!! '<?xml version="1.0" encoding="utf-8"?>' !!}
{{-- RSS 2.0 beslemesi (halka açık olaylar ve bakımlar). --}}
{{-- Değişkenler: $snapshot, $site, $locale, $entries (id, title, summary, url, at). --}}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ $site }} &#8211; {{ __('monitoring_status.page.title') }}</title>
        <link>{{ route('status.show', ['lang' => $locale]) }}</link>
        <description>{{ __('monitoring_status.page.description', ['site' => $site]) }}</description>
        <language>{{ $locale }}</language>
        <lastBuildDate>{{ $snapshot->generatedAt->utc()->toRssString() }}</lastBuildDate>
        <atom:link href="{{ route('status.feed.rss', ['lang' => $locale]) }}" rel="self" type="application/rss+xml"/>
@foreach ($entries as $entry)
        <item>
            <title>{{ $entry['title'] }}</title>
            <link>{{ $entry['url'] }}</link>
            <guid isPermaLink="false">{{ $entry['id'] }}</guid>
            <pubDate>{{ $entry['at']->utc()->toRssString() }}</pubDate>
            <description>{{ $entry['summary'] }}</description>
        </item>
@endforeach
    </channel>
</rss>
