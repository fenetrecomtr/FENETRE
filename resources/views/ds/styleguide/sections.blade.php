{{-- Section galerisi: sayfa bölümleri (section) kendi örnek içerikleriyle; her biri benzersiz bir kompozisyondur. --}}
@extends('ds.styleguide.shell')

@section('title', __('ds_styleguide.pages.sections').' · '.__('ds_styleguide.title'))

@php
    // Metin verisi çevirilerden gelir; yalnız metin olmayan alanlar (adres, yerleşim, eğilim, değer matrisi) burada eklenir.
    $manifesto = trans('ds_styleguide.sec.manifesto');
    $services = trans('ds_styleguide.sec.services');
    $bento = trans('ds_styleguide.sec.bento');
    $process = trans('ds_styleguide.sec.process');
    $metrics = trans('ds_styleguide.sec.metrics');
    $logos = trans('ds_styleguide.sec.logos');
    $testimonials = trans('ds_styleguide.sec.testimonials');
    $product = trans('ds_styleguide.sec.product');
    $system = trans('ds_styleguide.sec.system');
    // Düğüm adları ve alt yazıları çevirilerden gelir; kenar ve simge teknik değerdir, burada eklenir.
    $systemLayout = [['top', 'cart'], ['top', 'box'], ['top', 'wallet'], ['top', 'users'], ['start', 'receipt'], ['start', 'truck'], ['start', 'wrench'], ['end', 'globe'], ['end', 'cart'], ['end', 'login'], ['bottom', 'chart'], ['bottom', 'document'], ['bottom', 'mail']];
    $systemNodes = collect($system['nodes'])->map(fn (array $node, int $index): array => $node + ['side' => $systemLayout[$index][0], 'icon' => $systemLayout[$index][1]])->all();
    $pricing = trans('ds_styleguide.sec.pricing');
    $cases = trans('ds_styleguide.sec.cases');
    $faq = trans('ds_styleguide.sec.faq');
    $cta = trans('ds_styleguide.sec.cta');
    $team = trans('ds_styleguide.sec.team');
    $blog = trans('ds_styleguide.sec.blog');
    $blocks = trans('ds_styleguide.sec.blocks');
    $intro = trans('ds_styleguide.sec.intro');
    $split = trans('ds_styleguide.sec.split');
    $gallery = trans('ds_styleguide.sec.gallery');
    $stats = trans('ds_styleguide.sec.stats');
    $pullQuote = trans('ds_styleguide.sec.pullquote');
    $changelog = trans('ds_styleguide.sec.changelog');

    $withHref = fn (array $items): array => array_map(fn (array $item): array => $item + ['href' => '#main'], $items);

    $bentoLayout = [
        ['span' => 'hero', 'tone' => 'brand', 'icon' => 'sparkles'],
        ['span' => 'wide', 'tone' => 'default', 'icon' => 'bolt'],
        ['span' => 'base', 'tone' => 'muted', 'icon' => 'shield-check'],
        ['span' => 'tall', 'tone' => 'default', 'icon' => 'chart-bar'],
        ['span' => 'base', 'tone' => 'default', 'icon' => 'globe-alt'],
    ];
    $bentoItems = collect($bento['items'])->map(fn (array $item, int $index): array => $item + $bentoLayout[$index])->all();
    $bentoItems[0]['points'] = $bento['points'];
    $bentoItems[3]['stat'] = $bento['stat'];
    $bentoItems[3]['stat_label'] = $bento['stat_label'];

    // Aynı bileşenin ikinci örneği ayrı bir başlık taşır: iki bölge işareti aynı adı paylaşmaz.
    $variantTitles = trans('ds_styleguide.sec.variant_titles');

    // Eğilim yönü ile değer yargısı ayrıdır: yanıt süresinin düşmesi olumludur (yeşil), oku düşüştür.
    $trends = [['trend' => 'up'], ['trend' => 'down', 'sentiment' => 'positive'], ['trend' => 'flat'], ['trend' => 'up']];
    $metricRows = collect($metrics['rows'])->map(fn (array $row, int $index): array => $row + $trends[$index])->all();

    // Fiyat matrisi: satır sırasına göre, plan sırasıyla değerler (true dahil, false/null değil, metin olduğu gibi). Değerler dilden bağımsız sayılardır.
    $featureValues = [['3', '25', '100'], [true, true, true], ['1', '5', '20'], [true, true, true], [false, true, true], [false, false, true]];
    $pricingGroups = collect($pricing['groups'])->map(fn (array $group, int $g): array => [
        'title' => $group['title'],
        'rows' => collect($group['rows'])->map(fn (array $row, int $r): array => $row + ['values' => $featureValues[$g * 3 + $r]])->all(),
    ])->all();
    $pricingPlans = collect($pricing['plans'])->map(fn (array $plan, int $index): array => [
        ...$plan,
        'cta' => ['label' => $plan['cta'], 'href' => '#main'],
        'featured' => $index === 1,
    ])->all();

    $postItems = $withHref($blog['posts']);
    foreach ($postItems as $index => $post) {
        $postItems[$index] += ['date' => '2026-03-'.str_pad((string) (10 + $index), 2, '0', STR_PAD_LEFT), 'read_minutes' => 3 + $index];
    }
    $featuredPost = $blog['featured'] + ['href' => '#main', 'date' => '2026-03-14', 'read_minutes' => 6];

    // Örnek görseller yalnız katalogdadır: açık tonlu, metin ve marka içermeyen çizimler.
    $image = fn (string $name, string $alt, int $width, int $height): array => ['src' => route('design-system.media', ['name' => $name]), 'alt' => $alt, 'width' => $width, 'height' => $height];
    $screens = [['dashboard', 1232, 720], ['list', 960, 640], ['detail', 640, 640]];
    $shots = collect($gallery['captions'])->map(function (string $caption, int $index) use ($image, $screens): array {
        [$name, $width, $height] = $screens[$index % count($screens)];

        // Altyazı görseli zaten adlandırır: alt metni altyazıyı tekrarlamaz (boş alt = süs görsel), ekran okuyucu iki kez okumaz.
        return $image($name, '', $width, $height) + ['caption' => $caption];
    })->all();
    $serviceIcons = ['cube', 'chart-bar', 'shield-check', 'globe-alt', 'bolt', 'users'];
    $iconServices = collect($withHref($services['items']))->map(fn (array $item, int $index): array => $item + ['icon' => $serviceIcons[$index % count($serviceIcons)]])->all();
    $compactRows = array_map(fn (array $row): array => ['label' => $row['label'], 'value' => $row['value'], 'unit' => $row['unit'] ?? null], array_slice($metricRows, 0, 3));
    $members = $withHref($team['members']);
    $members[0]['image'] = $image('portrait', $members[0]['name'], 480, 480);
@endphp

@section('page')
    <x-ui.styleguide.specimen id="manifesto" :names="['section.hero-manifesto']" :title="__('ds_styleguide.groups.sections.manifesto')" :description="__('ds_styleguide.notes.manifesto')" layout="stack" bleed>
        <x-ui.section.hero-manifesto heading-tag="h2" :eyebrow="$manifesto['eyebrow']" :title="$manifesto['heading']" :description="$manifesto['lead']" :clauses="$manifesto['clauses']" :meta="$manifesto['meta']">
            <x-slot:actions>
                <x-ui.button href="#main">{{ __('ds_styleguide.s.action_primary') }}</x-ui.button>
                <x-ui.button href="#main" variant="outline">{{ __('ds_styleguide.s.link_text') }}</x-ui.button>
            </x-slot:actions>
        </x-ui.section.hero-manifesto>
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="product" :names="['section.hero-product']" :title="__('ds_styleguide.groups.sections.product')" :description="__('ds_styleguide.notes.product')" layout="stack" bleed>
        <x-ui.section.hero-product
            heading-tag="h2"
            :eyebrow="$product['eyebrow']"
            :title="$product['title']"
            :description="$product['description']"
            :actions="[['label' => $product['actions'][0], 'href' => '#main'], ['label' => $product['actions'][1], 'href' => '#main']]"
            :notes="$product['notes']"
            :caption="$product['caption']"
            :image="$image('dashboard', $product['caption'], 1232, 720)"
        />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="product-plain" :names="['section.hero-product']" :title="__('ds_styleguide.groups.sections.product-plain')" :description="__('ds_styleguide.notes.product_plain')" layout="stack" bleed>
        <x-ui.section.hero-product id="product-plain-section" heading-tag="h2" :title="$variantTitles['product']" :description="$product['description']" :actions="[['label' => $product['actions'][0], 'href' => '#main']]" :caption="$product['caption']" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="system" :names="['section.hero-system']" :title="__('ds_styleguide.groups.sections.system')" :description="__('ds_styleguide.notes.system')" layout="stack" bleed>
        <x-ui.section.hero-system
            id="system-section"
            heading-tag="h2"
            :eyebrow="$system['eyebrow']"
            :title="$system['title']"
            :description="$system['description']"
            :actions="[['label' => $system['actions'][0], 'href' => '#main'], ['label' => $system['actions'][1], 'href' => '#main']]"
            :core="$system['core']"
            :labels="$system['labels']"
            :nodes="$systemNodes"
            :caption="$system['caption']"
        />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="system-map" :names="['system-map']" :title="__('ds_styleguide.groups.sections.system-map')" :description="__('ds_styleguide.notes.system_map')" layout="stack" bleed>
        <x-ui.system-map :core="$system['core']" :labels="$system['labels']" :nodes="array_slice($systemNodes, 0, 9)" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="services" :names="['section.services-index']" :title="__('ds_styleguide.groups.sections.services')" :description="__('ds_styleguide.notes.services')" layout="stack" bleed>
        <x-ui.section.services-index :eyebrow="$services['eyebrow']" :title="$services['heading']" :description="$services['description']" :items="$withHref($services['items'])" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="services-icons" :names="['section.services-index']" :title="__('ds_styleguide.groups.sections.services-icons')" :description="__('ds_styleguide.notes.services_icons')" layout="stack" bleed>
        <x-ui.section.services-index id="services-icons-section" :title="$variantTitles['services']" :items="$iconServices" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="bento" :names="['section.feature-bento']" :title="__('ds_styleguide.groups.sections.bento')" :description="__('ds_styleguide.notes.bento')" layout="stack" bleed>
        <x-ui.section.feature-bento :eyebrow="$bento['eyebrow']" :title="$bento['heading']" :description="$bento['description']" :items="$bentoItems" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="process" :names="['section.process-rail']" :title="__('ds_styleguide.groups.sections.process')" :description="__('ds_styleguide.notes.process')" layout="stack" bleed>
        <x-ui.section.process-rail :eyebrow="$process['eyebrow']" :title="$process['heading']" :description="$process['description']" :steps="$process['steps']" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="metrics" :names="['section.metrics-ledger']" :title="__('ds_styleguide.groups.sections.metrics')" :description="__('ds_styleguide.notes.metrics')" layout="stack" bleed>
        <x-ui.section.metrics-ledger :eyebrow="$metrics['eyebrow']" :title="$metrics['heading']" :description="$metrics['description']" :caption="$metrics['caption']" :headers="$metrics['headers']" :rows="$metricRows" :total="$metrics['total']" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="metrics-compact" :names="['section.metrics-ledger']" :title="__('ds_styleguide.groups.sections.metrics-compact')" :description="__('ds_styleguide.notes.metrics_compact')" layout="stack" bleed>
        <x-ui.section.metrics-ledger id="metrics-compact-section" :title="$variantTitles['metrics']" :rows="$compactRows" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="stats" :names="['section.stats-band']" :title="__('ds_styleguide.groups.sections.stats')" :description="__('ds_styleguide.notes.stats')" layout="stack" bleed>
        <x-ui.section.stats-band :eyebrow="$stats['eyebrow']" :title="$stats['heading']" :description="$stats['description']" :items="$stats['items']" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="logos" :names="['section.logo-wall-marquee']" :title="__('ds_styleguide.groups.sections.logos')" :description="__('ds_styleguide.notes.logos')" layout="stack" bleed>
        <x-ui.section.logo-wall-marquee :title="$logos['heading']" :items="collect($logos['names'])->map(fn (string $name): array => ['name' => $name, 'href' => '#main'])->all()" :rows="2" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="logos-static" :names="['section.logo-wall-marquee']" :title="__('ds_styleguide.groups.sections.logos-static')" :description="__('ds_styleguide.notes.logos_static')" layout="stack" bleed>
        <x-ui.section.logo-wall-marquee id="logos-static-section" static :title="$variantTitles['logos_static']" :items="collect($logos['names'])->map(fn (string $name): array => ['name' => $name, 'href' => '#main'])->all()" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="logos-grid" :names="['section.logo-wall-marquee']" :title="__('ds_styleguide.groups.sections.logos-grid')" :description="__('ds_styleguide.notes.logos_grid')" layout="stack" bleed>
        <x-ui.section.logo-wall-marquee id="logos-grid-section" grid :title="$variantTitles['logos_grid']" :items="collect($logos['names'])->map(fn (string $name, int $index): array => ['name' => $name] + ($index % 2 === 0 ? ['href' => '#main'] : []))->all()" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="testimonials" :names="['section.testimonial-stack']" :title="__('ds_styleguide.groups.sections.testimonials')" :description="__('ds_styleguide.notes.testimonials')" layout="stack" bleed>
        <x-ui.section.testimonial-stack :eyebrow="$testimonials['eyebrow']" :title="$testimonials['heading']" :description="$testimonials['description']" :items="$testimonials['items']" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="testimonials-single" :names="['section.testimonial-stack']" :title="__('ds_styleguide.groups.sections.testimonials-single')" :description="__('ds_styleguide.notes.testimonials_single')" layout="stack" bleed>
        <x-ui.section.testimonial-stack id="testimonials-single-section" :title="$variantTitles['testimonials']" :items="[$testimonials['items'][0]]" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="pullquote" :names="['section.pull-quote']" :title="__('ds_styleguide.groups.sections.pullquote')" :description="__('ds_styleguide.notes.pullquote')" layout="stack" bleed>
        <x-ui.section.pull-quote :title="$pullQuote['heading']" :quote="$pullQuote['quote']" :author="$pullQuote['author']" :role="$pullQuote['role']" :company="$pullQuote['company']" :metric="$pullQuote['metric']" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="pricing" :names="['section.pricing-compare']" :title="__('ds_styleguide.groups.sections.pricing')" :description="__('ds_styleguide.notes.pricing')" layout="stack" bleed>
        <x-ui.section.pricing-compare :title="$pricing['title']" :description="$pricing['description']" :plans="$pricingPlans" :groups="$pricingGroups" :note="$pricing['note']" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="cases" :names="['section.case-study-strip']" :title="__('ds_styleguide.groups.sections.cases')" :description="__('ds_styleguide.notes.cases')" layout="stack" bleed>
        <x-ui.section.case-study-strip :title="$cases['title']" :description="$cases['description']" :cases="$withHref($cases['cases'])" :link="['label' => $cases['link'], 'href' => '#main']" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="faq" :names="['section.faq-split']" :title="__('ds_styleguide.groups.sections.faq')" :description="__('ds_styleguide.notes.faq')" layout="stack" bleed>
        <x-ui.section.faq-split
            :title="$faq['title']"
            :description="$faq['description']"
            :items="collect($faq['items'])->map(fn (array $item, int $index): array => $item + ['open' => $index === 0])->all()"
            :actions="[['label' => $faq['action'], 'href' => '#main', 'variant' => 'outline']]"
            :help="['title' => $faq['help']['title'], 'text' => $faq['help']['text'], 'actions' => [['label' => $faq['help']['action'], 'href' => '#main']]]"
            group
        />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="cta" :names="['section.cta-band']" :title="__('ds_styleguide.groups.sections.cta')" :description="__('ds_styleguide.notes.cta')" layout="stack" bleed>
        <x-ui.section.cta-band
            :title="$cta['title']"
            :description="$cta['description']"
            :form="['action' => route('design-system.show', ['page' => 'sections', ...$langQuery]), 'method' => 'get', 'submit' => $cta['submit'], 'label' => $cta['label'], 'placeholder' => $cta['placeholder']]"
            :note="$cta['note']"
        />
        <x-ui.section.cta-band id="cta-muted" tone="muted" :title="$cta['muted_title']" :actions="[['label' => $cta['actions'][0], 'href' => '#main'], ['label' => $cta['actions'][1], 'href' => '#main']]" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="cta-footer" :names="['section.cta-band']" :title="__('ds_styleguide.groups.sections.cta-footer')" :description="__('ds_styleguide.notes.cta_footer')" layout="stack" bleed>
        <x-ui.section.cta-band id="cta-footer-section" variant="footer" tone="muted" :title="$variantTitles['cta_footer']" :description="$cta['description']" :actions="[['label' => $cta['actions'][0], 'href' => '#main'], ['label' => $cta['actions'][1], 'href' => '#main']]" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="cta-states" :names="['section.cta-band']" :title="__('ds_styleguide.groups.sections.cta-states')" :description="__('ds_styleguide.notes.cta_states')" layout="stack" bleed>
        <x-ui.section.cta-band
            id="cta-states-section"
            :title="$variantTitles['cta_states']"
            :description="$cta['description']"
            :form="[
                'action' => route('design-system.show', ['page' => 'sections', ...$langQuery]), 'method' => 'get', 'submit' => $cta['submit'], 'label' => $cta['label'], 'placeholder' => $cta['placeholder'],
                'value' => 'ad@example', 'error' => $cta['error'], 'status' => $cta['status'], 'consent' => $cta['consent'], 'honeypot' => 'website',
            ]"
        />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="team" :names="['section.team-roster']" :title="__('ds_styleguide.groups.sections.team')" :description="__('ds_styleguide.notes.team')" layout="stack" bleed>
        <x-ui.section.team-roster :title="$team['title']" :description="$team['description']" :members="$members" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="blog" :names="['section.blog-feed']" :title="__('ds_styleguide.groups.sections.blog')" :description="__('ds_styleguide.notes.blog')" layout="stack" bleed>
        <x-ui.section.blog-feed :title="$blog['title']" :description="$blog['description']" :featured="$featuredPost + ['image' => $image('dashboard', $featuredPost['title'], 1232, 720)]" :posts="$postItems" :link="['label' => $blog['link'], 'href' => '#main']" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="blog-list" :names="['section.blog-feed']" :title="__('ds_styleguide.groups.sections.blog-list')" :description="__('ds_styleguide.notes.blog_list')" layout="stack" bleed>
        <x-ui.section.blog-feed id="blog-list-section" :title="$variantTitles['blog']" :posts="$postItems" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="changelog" :names="['section.changelog']" :title="__('ds_styleguide.groups.sections.changelog')" :description="__('ds_styleguide.notes.changelog')" layout="stack" bleed>
        <x-ui.section.changelog :eyebrow="$changelog['eyebrow']" :title="$changelog['heading']" :description="$changelog['description']" :releases="$changelog['releases']" :link="['label' => $changelog['link'], 'href' => '#main']" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="intro" :names="['section.intro']" :title="__('ds_styleguide.groups.sections.intro')" :description="__('ds_styleguide.notes.intro')" layout="stack" bleed>
        <x-ui.section.intro :eyebrow="$intro['eyebrow']" :title="$intro['heading']" :description="$intro['text']" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="split" :names="['section.feature-split']" :title="__('ds_styleguide.groups.sections.split')" :description="__('ds_styleguide.notes.split')" layout="stack" bleed>
        <x-ui.section.feature-split :title="$split['title']" :description="$split['text']" :bullets="$split['bullets']" :actions="[['label' => $split['action'], 'href' => '#main']]" :image="$image('list', $split['title'], 960, 640)" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="split-left" :names="['section.feature-split']" :title="__('ds_styleguide.groups.sections.split-left')" :description="__('ds_styleguide.notes.split_left')" layout="stack" bleed>
        <x-ui.section.feature-split id="split-left-section" position="left" :title="$variantTitles['split_left']" :description="$split['text']" :bullets="$split['bullets']" :image="$image('detail', $split['title'], 640, 640)" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="split-plain" :names="['section.feature-split']" :title="__('ds_styleguide.groups.sections.split-plain')" :description="__('ds_styleguide.notes.split_plain')" layout="stack" bleed>
        <x-ui.section.feature-split id="split-plain-section" :title="$variantTitles['split_plain']" :description="$split['text']" :bullets="$split['bullets']" />
    </x-ui.styleguide.specimen>

    <x-ui.styleguide.specimen id="gallery" :names="['section.screenshot-gallery']" :title="__('ds_styleguide.groups.sections.gallery')" :description="__('ds_styleguide.notes.gallery')" layout="stack" bleed>
        <x-ui.section.screenshot-gallery :title="$gallery['heading']" :items="$shots" />
    </x-ui.styleguide.specimen>

    {{-- Sarmalayıcılı ardışık bloklar: sitedeki `BlockRenderer` çıktısının aynısı; aralığın iki katına çıkmadığını gösterir. --}}
    <x-ui.styleguide.specimen id="blocks" :title="__('ds_styleguide.groups.sections.blocks')" :description="__('ds_styleguide.notes.blocks')" layout="stack" bleed :classes="['.ui-block', 'data-spacing: sm | md | lg', 'data-tone: default | muted | brand', '--section-pad']">
        <div class="ui-block" data-spacing="md" data-tone="default">
            <x-ui.section.services-index id="blocks-services" :eyebrow="$services['eyebrow']" :title="$blocks['services_heading']" :description="$services['description']" :items="$withHref($services['items'])" />
        </div>
        <div class="ui-block" data-spacing="md" data-tone="muted">
            <x-ui.section.metrics-ledger id="blocks-metrics" :eyebrow="$metrics['eyebrow']" :title="$blocks['metrics_heading']" :description="$metrics['description']" :caption="$metrics['caption']" :headers="$metrics['headers']" :rows="$metricRows" :total="$metrics['total']" />
        </div>
    </x-ui.styleguide.specimen>
@endsection
