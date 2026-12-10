{{--
    Blog listeleri: blog dizini, kategori, etiket ve yazar sayfaları (aynı görünüm, farklı başlık ve açıklama).
    Veri (`ListingView`, işleyiciler verir):
        $heading   [title, description, eyebrow, avatar]  sayfa başlığı bloğu; avatar yazar adıdır
        $filters   kategori çipleri [label (null = "Tümü"), href, count, current]; boşsa basılmaz
        $featured  öne çıkan yazı (yalnız blog dizininin ilk sayfası); $posts akıştaki diğer yazılar
        $paginator sayfalayıcı; $isEmpty gösterilecek yazı yok; $feed RSS bağlantısı [url, title] ya da null
        $body      (yalnız blog dizini) sayfanın kendi blokları; $hasEntryBlock ilk blok sayfanın H1'ini üretiyor mu
        $crumbs    görünür ekmek kırıntısı
--}}
@extends('site.layouts.app')

@push('head')
    @vite('resources/css/entries/site-blog.css')
    @isset($feed)
        <link rel="alternate" type="application/rss+xml" title="{{ $feed['title'] }}" href="{{ $feed['url'] }}">
    @endisset
@endpush

@section('content')
    @if ($hasEntryBlock ?? false)
        @include('site.content.partials.entry-crumbs')
        {!! $body !!}
    @else
        <x-ui.page-header :title="$heading['title']" :description="$heading['description']" :eyebrow="$heading['eyebrow']" :breadcrumbs="$crumbs">
            @if ($heading['avatar'] !== null)
                <x-slot:meta>
                    <x-ui.byline :name="$heading['avatar']" size="md">{{ trans_choice('site_blog.term.post_count', $paginator->total(), ['count' => $paginator->total()]) }}</x-ui.byline>
                </x-slot:meta>
            @endif
        </x-ui.page-header>
    @endif

    @if ($filters !== [])
        <div class="ui-page-body">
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
        </div>
    @endif

    @if ($isEmpty)
        <div class="ui-page-body">
            <x-ui.empty-state :title="__('site_blog.empty.title')" :description="__('site_blog.empty.text')" icon="newspaper" variant="dashed" as="h2" />
        </div>
    @else
        <x-ui.section.blog-feed :title="__('site_blog.feed.title')" :featured="$featured" :posts="$posts" />

        {{-- Tek sayfalık listede sayfalama basılmaz: boş gövde bandın altında beyaz şerit bırakırdı. --}}
        @if ($paginator->hasPages())
            <div class="ui-page-body">
                <x-ui.pagination :paginator="$paginator" :label="__('site_blog.pagination.label')" />
            </div>
        @endif
    @endif

    @unless ($hasEntryBlock ?? false)
        {!! $body ?? '' !!}
    @endunless
@endsection
