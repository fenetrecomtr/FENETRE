{{--
    Blog yazısı. Veri (`PostHandler` verir):
        $title, $excerpt          başlık ve özet (sayfa açıklaması)
        $category                 [name, path] ya da null
        $author                   [name, path, job_title, bio] ya da null
        $tags                     [label, href]
        $cover                    kapak görseli [url, alt, width, height] ya da null
        $body                     çizilmiş gövde (başlıklara sunucuda kimlik verilmiş, zengin metin `ui.prose` içinde); $toc içindekiler maddeleri [id, label, level]
        $publishedAt, $modifiedAt yayın ve son değişiklik anı; $readingMinutes okuma süresi
        $share                    paylaşım bağlantıları [name, label, href, external]
        $previous, $next          komşu yazı kartları; $related ilgili yazı kartları
        $feed                     RSS bağlantısı ya da null; $crumbs görünür ekmek kırıntısı; $seo çözülmüş SEO
--}}
@extends('site.layouts.app')

@push('head')
    @vite('resources/css/entries/site-blog.css')
    @isset($feed)
        <link rel="alternate" type="application/rss+xml" title="{{ $feed['title'] }}" href="{{ $feed['url'] }}">
    @endisset
    {{-- Open Graph makale alanları: yalnız panelde/varsayılanda tür `article` ise basılır. --}}
    @if (($seo->og['type'] ?? null) === 'article')
        <meta property="article:published_time" content="{{ $publishedAt->toIso8601String() }}">
        <meta property="article:modified_time" content="{{ $modifiedAt->toIso8601String() }}">
        @isset($category)
            <meta property="article:section" content="{{ $category['name'] }}">
        @endisset
        @foreach ($tags as $tag)
            <meta property="article:tag" content="{{ $tag['label'] }}">
        @endforeach
    @endif
@endpush

@section('content')
    <article>
        <x-ui.page-header :title="$title" :description="$excerpt" :eyebrow="$category['name'] ?? null" :breadcrumbs="$crumbs">
            <x-slot:meta>
                @isset($author)
                    <x-ui.byline :name="$author['name']" :href="$author['path']" size="sm" />
                @endisset
                <x-ui.post-meta size="sm" :published="$publishedAt" :updated="$modifiedAt" :minutes="$readingMinutes" />
            </x-slot:meta>
        </x-ui.page-header>

        <div class="ui-page-body">
            <div class="ui-split blog-post-split" data-aside="sm" data-stretch>
                @if ($toc !== [])
                    <aside class="ui-split-aside">
                        <x-ui.table-of-contents :items="$toc" collapsible sticky variant="rail" />
                    </aside>
                @endif

                <div class="ui-split-main ui-stack blog-post-main" data-gap="lg">
                    @isset($cover)
                        <figure class="ui-cover">
                            <x-ui.image :src="$cover['url']" :alt="$cover['alt']" :width="$cover['width'] && $cover['height'] ? $cover['width'] : null" :height="$cover['width'] && $cover['height'] ? $cover['height'] : null" eager />
                        </figure>
                    @endisset

                    <div class="blog-post-body">{!! $body !!}</div>

                    @if ($tags !== [])
                        <x-ui.tag-list :items="$tags" variant="soft" size="sm" :label="__('ds_data.tag_list_label')" />
                    @endif

                    <nav class="blog-share" data-rule="top" aria-label="{{ __('site_blog.share.label') }}">
                        <x-ui.text variant="small" tone="muted">{{ __('site_blog.share.label') }}</x-ui.text>
                        <ul class="ui-actions">
                            @foreach ($share as $link)
                                <li>
                                    <x-ui.button
                                        variant="outline"
                                        size="sm"
                                        :href="$link['href']"
                                        :label="$link['label']"
                                        :external="$link['external']"
                                    >{{ $link['name'] }}</x-ui.button>
                                </li>
                            @endforeach
                        </ul>
                    </nav>

                    @isset($author)
                        <x-ui.card variant="muted" as="aside" class="blog-author" aria-labelledby="blog-author-title">
                            <x-ui.card.content class="blog-author-inner">
                                <x-ui.avatar :name="$author['name']" size="lg" />
                                <div class="ui-stack" data-gap="xs">
                                    <x-ui.text variant="eyebrow" id="blog-author-title">{{ __('site_blog.author.heading') }}</x-ui.text>
                                    <x-ui.heading level="3" size="lg">
                                        @if ($author['path'] !== null)
                                            <x-ui.link :href="$author['path']" variant="plain">{{ $author['name'] }}</x-ui.link>
                                        @else
                                            {{ $author['name'] }}
                                        @endif
                                    </x-ui.heading>
                                    @if ($author['job_title'] !== '')
                                        <x-ui.text variant="small" tone="muted">{{ $author['job_title'] }}</x-ui.text>
                                    @endif
                                    @if ($author['bio'] !== '')
                                        <x-ui.text tone="muted">{{ $author['bio'] }}</x-ui.text>
                                    @endif
                                    @if ($author['path'] !== null)
                                        <x-ui.text variant="small" class="blog-author-more"><x-ui.link :href="$author['path']" hit>{{ __('site_blog.author.all_posts', ['name' => $author['name']]) }}</x-ui.link></x-ui.text>
                                    @endif
                                </div>
                            </x-ui.card.content>
                        </x-ui.card>
                    @endisset

                    @if ($previous !== null || $next !== null)
                        <nav class="blog-post-nav" aria-label="{{ __('site_blog.post_nav.label') }}">
                            @if ($previous !== null)
                                <x-ui.card :href="$previous->path" variant="outline" size="sm" rel="prev">
                                    <x-ui.card.header>
                                        <x-ui.card.description><x-ui.icon name="arrow-left" size="sm" /> {{ __('site_blog.post_nav.previous') }}</x-ui.card.description>
                                        <x-ui.card.title as="p">{{ $previous->title }}</x-ui.card.title>
                                    </x-ui.card.header>
                                </x-ui.card>
                            @endif
                            @if ($next !== null)
                                <x-ui.card :href="$next->path" variant="outline" size="sm" rel="next" data-direction="next">
                                    <x-ui.card.header>
                                        <x-ui.card.description>{{ __('site_blog.post_nav.next') }} <x-ui.icon name="arrow-right" size="sm" /></x-ui.card.description>
                                        <x-ui.card.title as="p">{{ $next->title }}</x-ui.card.title>
                                    </x-ui.card.header>
                                </x-ui.card>
                            @endif
                        </nav>
                    @endif
                </div>
            </div>
        </div>

        @if ($related !== [])
            <section class="ui-block ui-band" data-tone="muted" aria-labelledby="blog-related-title">
                <div class="ui-container ui-stack">
                    <x-ui.section-head id="blog-related-title" :title="__('site_blog.related.title')" />
                    <ul class="blog-related-grid" data-count="{{ min(count($related), 3) }}">
                        @foreach ($related as $card)
                            <li>
                                <x-ui.card :href="$card->path" variant="outline" size="sm">
                                    @if ($card->cover !== null)
                                        <x-ui.card.media :src="$card->cover['url']" :alt="$card->cover['alt']" :width="$card->cover['width']" :height="$card->cover['height']" />
                                    @endif
                                    <x-ui.card.header>
                                        <x-ui.card.title as="h3">{{ $card->title }}</x-ui.card.title>
                                        @if ($card->excerpt !== '')
                                            <x-ui.card.description>{{ $card->excerpt }}</x-ui.card.description>
                                        @endif
                                    </x-ui.card.header>
                                    <x-ui.card.footer>
                                        <x-ui.post-meta :published="$card->publishedAt" :minutes="$card->readingMinutes" />
                                    </x-ui.card.footer>
                                </x-ui.card>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif
    </article>
@endsection
