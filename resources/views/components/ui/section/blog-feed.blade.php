{{--
    Blog akışı (editoryal): solda tek öne çıkan yazı kartı (kapak, yazı bilgisi, özet, yazar), sağda küçük kapaklı kompakt dizin. Kart ızgarası değildir.
    Tarih Carbon/ISO metni olabilir; <time> etiketi ve etkin dile göre kısa tarih biçimi (`ds_sections_b.blog_date_format`) `x-ui.post-meta` ile üretilir.
    Meta satırı (kategori, tarih, süre) yazı sayfası ve ilgili yazı kartlarıyla aynı bileşendir. Kartın tamamı tıklanır: bağlantı başlıktadır.

    Kullanım:  <x-ui.section.blog-feed :title="..." :featured="[...]" :posts="[...]" />
    Props:     eyebrow      Başlığın üstündeki kısa etiket
               title        Bölüm başlığı (zorunlu)
               description  Başlık altı açıklama
               featured     Öne çıkan yazı: title, href (zorunlu); excerpt, category, date, read_minutes, author,
                            image [src, alt, width, height, srcset, sizes, priority]; `alt` süs görsel için boş bırakılır (başlıkla aynı metin yazılmaz); `priority` true ise
                            görsel ilk ekrandadır: hemen yüklenir (fetchpriority=high)
               posts        Akış yazıları: title, href (zorunlu; eksikse yazı atılır); category, date, read_minutes, image [src, alt, width, height]
                            (dizinde küçük kapak; görsel yoksa simge kutusu). Öne çıkan yazı ya da liste yoksa bölüm basılmaz
               link         Bölüm sağ üst bağlantısı: [label, href]
               headingTag   h2 (varsayılan) | h3
               id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
    Slot:      toolbar      Başlık satırının sağında duran araçlar (örn. kategori çipleri); doluysa `link` yerine basılır
--}}
@use('App\Support\DesignSystem\SafeHref')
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
    $hasToolbar = isset($toolbar) && trim((string) $toolbar) !== '';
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
    // Süs görselin alt metni başlığı tekrar etmez: başlıkla aynıysa boş bırakılır.
    $altFor = fn (array $post): string => ($post['image']['alt'] ?? '') === $post['title'] ? '' : (string) ($post['image']['alt'] ?? '');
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
                @if ($hasToolbar)
                    <div class="ui-blog-feed-toolbar">{{ $toolbar }}</div>
                @elseif ($link)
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
                                    alt="{{ $altFor($featured) }}"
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

                        <div class="ui-blog-feed-featured-body">
                            <x-ui.post-meta :published="$moment($featured['date'] ?? null)" :minutes="$featured['read_minutes'] ?? null">
                                @isset($featured['category'])
                                    <span class="ui-blog-feed-category">{{ $featured['category'] }}</span>
                                @endisset
                            </x-ui.post-meta>

                            <x-ui.heading :level="SectionHeading::level($subTag)" size="lg" class="ui-blog-feed-featured-title">
                                <a href="{{ SafeHref::clean($featured['href']) }}" class="ui-blog-feed-stretch">{{ $featured['title'] }}</a>
                            </x-ui.heading>

                            @isset($featured['excerpt'])
                                <p class="ui-blog-feed-excerpt">{{ $featured['excerpt'] }}</p>
                            @endisset

                            {{-- Alt satır: yazar ve okuma çağrısı. Çağrı görsel ipucudur; bağlantı başlıktadır, ekran okuyucu bir kez okur. --}}
                            <div class="ui-blog-feed-featured-foot">
                                @isset($featured['author'])
                                    <x-ui.byline :name="$featured['author']" />
                                @endisset
                                <span class="ui-blog-feed-more" aria-hidden="true">
                                    {{ __('ds_sections_b.blog_read_more') }}
                                    <x-ui.icon name="arrow-right" size="sm" />
                                </span>
                            </div>
                        </div>
                    </article>
                @endif

                @if (count($posts) > 0)
                    <div class="ui-blog-feed-index">
                        {{-- Listenin görünür tek başlığı bölüm başlığıdır; ikinci bir "son yazılar" başlığı basılmaz. --}}
                        <ol class="ui-blog-feed-list">
                            @foreach ($posts as $post)
                                <li class="ui-blog-feed-item">
                                    <article class="ui-blog-feed-entry">
                                        <div class="ui-blog-feed-thumb">
                                            @if (! empty($post['image']))
                                                <img
                                                    src="{{ $post['image']['src'] }}"
                                                    alt="{{ $altFor($post) }}"
                                                    @isset($post['image']['width']) width="{{ $post['image']['width'] }}" @endisset
                                                    @isset($post['image']['height']) height="{{ $post['image']['height'] }}" @endisset
                                                    loading="lazy"
                                                    decoding="async"
                                                >
                                            @else
                                                <span class="ui-blog-feed-cover-empty" aria-hidden="true"><x-ui.icon name="document-text" size="sm" /></span>
                                            @endif
                                        </div>
                                        <div class="ui-blog-feed-entry-body">
                                            <x-ui.post-meta :published="$moment($post['date'] ?? null)" :minutes="$post['read_minutes'] ?? null">
                                                @isset($post['category'])
                                                    <span class="ui-blog-feed-category">{{ $post['category'] }}</span>
                                                @endisset
                                            </x-ui.post-meta>
                                            <{{ $subTag }} class="ui-blog-feed-entry-title">
                                                <a href="{{ SafeHref::clean($post['href']) }}" class="ui-blog-feed-stretch">{{ $post['title'] }}</a>
                                            </{{ $subTag }}>
                                        </div>
                                        <x-ui.icon name="arrow-up-right" size="sm" class="ui-blog-feed-arrow" />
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
