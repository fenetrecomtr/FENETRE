{{--
    Blog listeleri: blog dizini, kategori, etiket ve yazar sayfaları (aynı görünüm, farklı başlık ve açıklama).
    Veri (`ListingView`, işleyiciler verir):
        $heading   [title, description, eyebrow, note, avatar]  sayfa başlığı bloğu; note şeritteki kısa not, avatar yazar adıdır
        $filters   kategori çipleri [label (null = "Tümü"), href, count, current]; akışın başlık satırında durur, boşsa basılmaz
        $featured  öne çıkan yazı (yalnız blog dizininin ilk sayfası); $posts akıştaki diğer yazılar
        $postCount okura gösterilen toplam yazı (öne çıkan dahil); $paginator sayfalayıcı; $isEmpty gösterilecek yazı yok; $feed RSS bağlantısı [url, title] ya da null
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
        <x-ui.page-header :title="$heading['title']" :description="$heading['description']" :eyebrow="$heading['eyebrow']" :eyebrow-note="$heading['note'] ?? null" :breadcrumbs="$crumbs">
            <x-slot:media>
                <x-ui.iso-scene layout="press" :nodes="[
                    ['label' => __('site_blog.scene.post1'), 'caption' => __('site_blog.scene.topic1')],
                    ['label' => __('site_blog.scene.post2'), 'caption' => __('site_blog.scene.topic2')],
                    ['label' => __('site_blog.scene.post3'), 'caption' => __('site_blog.scene.topic3')],
                ]" />
            </x-slot:media>
            @if ($heading['avatar'] !== null)
                <x-slot:meta>
                    <x-ui.byline :name="$heading['avatar']" size="md">{{ trans_choice('site_blog.term.post_count', $paginator->total(), ['count' => $paginator->total()]) }}</x-ui.byline>
                </x-slot:meta>
            @endif
        </x-ui.page-header>
    @endif

    @if ($isEmpty)
        <div class="ui-page-body ui-stack">
            @include('site.blog.partials.filters')
            <x-ui.empty-state :title="__('site_blog.empty.title')" :description="__('site_blog.empty.text')" icon="newspaper" variant="dashed" as="h2" />
        </div>
    @else
        <x-ui.section.blog-feed :title="__('site_blog.feed.title')" :eyebrow="trans_choice('site_blog.term.post_count', $postCount, ['count' => $postCount])" :featured="$featured" :posts="$posts">
            @if ($filters !== [])
                <x-slot:toolbar>
                    @include('site.blog.partials.filters')
                </x-slot:toolbar>
            @endif
        </x-ui.section.blog-feed>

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
