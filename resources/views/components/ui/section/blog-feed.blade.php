{{--
    Blog akışı (editoryal): solda tek öne çıkan yazı, sağda tarih sütunlu kompakt dizin. Kart ızgarası değildir.
    Tarih Carbon/ISO metni olabilir; <time> etiketi ve etkin dile göre kısa tarih biçimi (`ds_sections_b.blog_date_format`) otomatik üretilir.
    Meta satırı (kategori, tarih, süre) `x-ui.post-meta` ile basılır; yazı sayfası ve ilgili yazı kartlarıyla aynı bileşendir.

    Kullanım:  <x-ui.section.blog-feed :title="..." :featured="[...]" :posts="[...]" />
    Props:     eyebrow      Başlığın üstündeki kısa etiket
               title        Bölüm başlığı (zorunlu)
               description  Başlık altı açıklama
               featured     Öne çıkan yazı: title, href (zorunlu); excerpt, category, date, read_minutes, author,
                            image [src, alt, width, height, srcset, sizes, priority]; `alt` süs görsel için boş bırakılır (başlıkla aynı metin yazılmaz); `priority` true ise
                            görsel ilk ekrandadır: hemen yüklenir (fetchpriority=high)
               posts        Akış yazıları: title, href (zorunlu; eksikse yazı atılır); category, date, read_minutes
                            Öne çıkan yazı ya da liste yoksa bölüm basılmaz
               link         Bölüm sağ üst bağlantısı: [label, href]
               headingTag   h2 (varsayılan) | h3
               id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
--}}
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'eyebrow' => null,
    'title',
    'featured' => null,
    'posts' => [],
    'description' => null,
    'link' => null,
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
    // Bölüm içi alt başlıklar bölüm başlığının bir alt seviyesidir (as="h3" verilince kartlar h4 olur).
    $subTag = SectionHeading::below($tag);
    // Başlığı ya da adresi eksik yazı atılır; öne çıkan yazı geçersizse akış yalnız liste olur; hiç yazı kalmazsa bölüm basılmaz.
    $featured = is_array($featured) && SectionItems::keep([$featured], ['title', 'href']) !== [] ? $featured : null;
    $posts = SectionItems::keep($posts, ['title', 'href']);
    // Tarih değerini Carbon anına çevirir; boş ya da çözümlenemezse null döner.
    $moment = function (mixed $date): ?\Illuminate\Support\Carbon {
        if (blank($date)) {
            return null;
        }

        try {
            return \Illuminate\Support\Carbon::parse($date);
        } catch (\Throwable) {
            return null;
        }
    };
    $dateFormat = __('ds_sections_b.blog_date_format');
@endphp

@if ($featured !== null || $posts !== [])
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-blog-feed']) }} data-section="blog-feed" aria-labelledby="{{ $uid }}-title">
        <div class="ui-container">
            <header class="ui-blog-feed-head">
                <div>
                    @if (filled($eyebrow))
                        <p class="ui-sb-eyebrow">{{ $eyebrow }}</p>
                    @endif
                    <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $uid }}-title">{{ $title }}</x-ui.heading>
                    @if ($description)
                        <p class="ui-sb-lede">{{ $description }}</p>
                    @endif
                </div>
                @if ($link)
                    <x-ui.button :href="$link['href']" variant="link" icon-trailing="arrow-right">{{ $link['label'] }}</x-ui.button>
                @endif
            </header>

            <div class="ui-blog-feed-grid" data-layout="{{ $featured ? 'split' : 'list' }}">
                @if ($featured)
                    <article class="ui-blog-feed-featured">
                        <div class="ui-blog-feed-cover">
                            @if (! empty($featured['image']))
                                <img
                                    src="{{ $featured['image']['src'] }}"
                                    alt="{{ ($featured['image']['alt'] ?? '') === $featured['title'] ? '' : ($featured['image']['alt'] ?? '') }}"
                                    @isset($featured['image']['width']) width="{{ $featured['image']['width'] }}" @endisset
                                    @isset($featured['image']['height']) height="{{ $featured['image']['height'] }}" @endisset
                                    @isset($featured['image']['srcset']) srcset="{{ $featured['image']['srcset'] }}" sizes="{{ $featured['image']['sizes'] ?? '100vw' }}" @endisset
                                    @if ($featured['image']['priority'] ?? false) fetchpriority="high" @else loading="lazy" @endif
                                    decoding="async"
                                >
                            @else
                                <span class="ui-blog-feed-cover-empty" aria-hidden="true"><x-ui.icon name="photo" size="lg" /></span>
                            @endif
                            <x-ui.badge variant="secondary" class="ui-blog-feed-badge">{{ __('ds_sections_b.blog_featured') }}</x-ui.badge>
                        </div>

                        <x-ui.post-meta :published="$moment($featured['date'] ?? null)" :minutes="$featured['read_minutes'] ?? null">
                            @isset($featured['category'])
                                <span class="ui-blog-feed-category">{{ $featured['category'] }}</span>
                            @endisset
                        </x-ui.post-meta>

                        <x-ui.heading :level="SectionHeading::level($subTag)" size="lg" class="ui-blog-feed-featured-title">
                            <a href="{{ \App\Support\DesignSystem\SafeHref::clean($featured['href']) }}" class="ui-blog-feed-stretch">{{ $featured['title'] }}</a>
                        </x-ui.heading>

                        @isset($featured['excerpt'])
                            <p class="ui-blog-feed-excerpt">{{ $featured['excerpt'] }}</p>
                        @endisset

                        @isset($featured['author'])
                            <p class="ui-blog-feed-author">{{ __('ds_sections_b.blog_author', ['name' => $featured['author']]) }}</p>
                        @endisset
                    </article>
                @endif

                @if (count($posts) > 0)
                    <div class="ui-blog-feed-index">
                        {{-- Listenin görünür tek başlığı bölüm başlığıdır; ikinci bir "son yazılar" başlığı basılmaz. --}}
                        <ol class="ui-blog-feed-list">
                            @foreach ($posts as $post)
                                @php($postDate = $moment($post['date'] ?? null))
                                <li class="ui-blog-feed-item">
                                    <article class="ui-blog-feed-entry">
                                        @if ($postDate)
                                            <time class="ui-blog-feed-date" datetime="{{ $postDate->toDateString() }}">{{ $postDate->isoFormat($dateFormat) }}</time>
                                        @endif
                                        <div class="ui-blog-feed-entry-body">
                                            <x-ui.post-meta :minutes="$post['read_minutes'] ?? null">
                                                @isset($post['category'])
                                                    <span class="ui-blog-feed-category">{{ $post['category'] }}</span>
                                                @endisset
                                            </x-ui.post-meta>
                                            <{{ $subTag }} class="ui-blog-feed-entry-title">
                                                <a href="{{ \App\Support\DesignSystem\SafeHref::clean($post['href']) }}" class="ui-blog-feed-stretch">{{ $post['title'] }}</a>
                                            </{{ $subTag }}>
                                        </div>
                                    </article>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endif
