{!! '<?xml version="1.0" encoding="utf-8"?>' !!}
{{-- Atom beslemesi (halka açık olaylar ve bakımlar). --}}
{{-- Değişkenler: $snapshot, $site, $locale, $entries (id, title, summary, url, at). --}}
<feed xmlns="http://www.w3.org/2005/Atom" xml:lang="{{ $locale }}">
    <title>{{ $site }} &#8211; {{ __('monitoring_status.page.title') }}</title>
    <id>{{ route('status.show') }}</id>
    <link rel="self" type="application/atom+xml" href="{{ route('status.feed.atom', ['lang' => $locale]) }}"/>
    <link rel="alternate" type="text/html" href="{{ route('status.show', ['lang' => $locale]) }}"/>
    <updated>{{ $snapshot->generatedAt->utc()->toAtomString() }}</updated>
@foreach ($entries as $entry)
    <entry>
        <title>{{ $entry['title'] }}</title>
        <id>{{ route('status.show') }}#{{ $entry['id'] }}</id>
        <link rel="alternate" type="text/html" href="{{ $entry['url'] }}"/>
        <updated>{{ $entry['at']->utc()->toAtomString() }}</updated>
        <summary>{{ $entry['summary'] }}</summary>
    </entry>
@endforeach
</feed>
