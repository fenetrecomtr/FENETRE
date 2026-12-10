{{--
    Sayfalama: bağlantı tabanlı, JS'siz çalışır. İki kullanım:
        <x-ui.pagination :paginator="$posts" />                         Laravel paginator (url() sorgu dizgesini korur)
        <x-ui.pagination :current="2" :last="9" href="/blog?page=:page" />  Elle: `:page` yer tutucusu sayfa numarasıyla değişir
    Props:  paginator  LengthAwarePaginator | Paginator
            current    geçerli sayfa (paginator yoksa)
            last       son sayfa (paginator yoksa)
            href       adres kalıbı (paginator yoksa; `:page` zorunlu)
            variant    default (numaralı) | simple (yalnız önceki/sonraki + "Sayfa x / y")
            size       sm | md
            label      nav adı (verilmezse genel metin)
            showRange  true ve paginator toplam sayıyı biliyorsa "1–20 / 148" aralık metni yazılır (sayılar yerel biçimlenir)
    Numaralar kısaltılır: ilk, son, geçerli ± 1 ve aradaki boşluklar "…" olur.
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'paginator' => null,
    'current' => 1,
    'last' => 1,
    'href' => null,
    'variant' => 'default',
    'size' => 'md',
    'label' => null,
    'showRange' => false,
])

@php
    $variant = DataVariants::for('pagination')->variant($variant);
    $size = DataVariants::for('pagination')->size($size);

    if ($paginator !== null) {
        $current = $paginator->currentPage();
        $last = method_exists($paginator, 'lastPage') ? $paginator->lastPage() : ($paginator->hasMorePages() ? $current + 1 : $current);
    }

    // Aralık metni yalnız toplamı bilen (LengthAwarePaginator) paginatorda yazılır.
    $range = $showRange && $paginator !== null && method_exists($paginator, 'total') && $paginator->total() > 0
        ? __('ds_data.pagination_range', ['from' => \Illuminate\Support\Number::format($paginator->firstItem(), locale: app()->getLocale()), 'to' => \Illuminate\Support\Number::format($paginator->lastItem(), locale: app()->getLocale()), 'total' => \Illuminate\Support\Number::format($paginator->total(), locale: app()->getLocale())])
        : null;

    $current = max(1, (int) $current);
    $last = max($current, (int) $last);
    $urlFor = fn (int $page): string => \App\Support\DesignSystem\SafeHref::clean($paginator !== null ? $paginator->url($page) : str_replace(':page', (string) $page, (string) $href));

    // Gösterilecek numaralar: null = "…" boşluğu.
    $pages = [];
    $previous = 0;
    // Adaylar sabit sayıdadır (ilk, son, geçerli ve komşuları): sayfa numarası ne kadar büyük olursa olsun `range()` ile liste kurulmaz.
    $candidates = array_unique(array_filter([1, $last, $current - 1, $current, $current + 1], fn (int $page): bool => $page >= 1 && $page <= $last));
    sort($candidates);

    foreach ($candidates as $page) {
        if ($previous && $page - $previous > 1) {
            $pages[] = $page - $previous === 2 ? $previous + 1 : null;
        }
        $pages[] = $page;
        $previous = $page;
    }

    // Seyreltilmiş (dar dokunmatik) görünüm yalnız ilk, geçerli ve son sayfayı bırakır; diğerleri `data-extra` taşır.
    // Atlanan aralıkta tam listede "…" yoksa yalnız o görünümde görünen bir boşluk işareti eklenir.
    $essential = array_values(array_unique([1, $current, $last]));
    $entries = [];
    $shown = 0;
    $gapSinceShown = false;

    foreach ($pages as $page) {
        if ($page === null) {
            $entries[] = ['type' => 'gap', 'extra' => $gapSinceShown];
            $gapSinceShown = true;

            continue;
        }

        $keep = in_array($page, $essential, true);

        if ($keep) {
            if ($shown > 0 && $page - $shown > 1 && ! $gapSinceShown) {
                $entries[] = ['type' => 'compact'];
            }

            $shown = $page;
            $gapSinceShown = false;
        }

        $entries[] = ['type' => 'page', 'page' => $page, 'extra' => ! $keep];
    }
@endphp

@if ($last > 1)
    <nav {{ $attributes->merge(['class' => 'ui-pagination', 'data-variant' => $variant, 'data-size' => $size, 'aria-label' => $label ?? __('ds_data.pagination_label')]) }}>
        @if ($range)
            <p class="ui-pagination-range">{{ $range }}</p>
        @endif
        <ul class="ui-pagination-list">
            <li>
                @if ($current > 1)
                    <a class="ui-pagination-link hit-area press" href="{{ $urlFor($current - 1) }}" rel="prev" aria-label="{{ __('ds.previous') }}">
                        <x-ui.icon name="chevron-left" size="sm" />
                        @if ($variant === 'simple')
                            <span>{{ __('ds.previous') }}</span>
                        @endif
                    </a>
                @else
                    <span class="ui-pagination-link" aria-hidden="true" data-disabled>
                        <x-ui.icon name="chevron-left" size="sm" />
                        @if ($variant === 'simple')
                            <span>{{ __('ds.previous') }}</span>
                        @endif
                    </span>
                @endif
            </li>

            @if ($variant === 'simple')
                <li class="ui-pagination-status">{{ __('ds.page_of', ['current' => $current, 'total' => $last]) }}</li>
            @else
                @foreach ($entries as $entry)
                    @if ($entry['type'] === 'gap')
                        <li class="ui-pagination-gap" aria-hidden="true" @if ($entry['extra']) data-extra @endif>…</li>
                    @elseif ($entry['type'] === 'compact')
                        <li class="ui-pagination-gap" aria-hidden="true" data-compact>…</li>
                    @elseif ($entry['page'] === $current)
                        <li><span class="ui-pagination-link" aria-current="page"><span class="ui-sr-only">{{ __('ds_data.page_number', ['page' => $current]) }}</span><span aria-hidden="true">{{ $current }}</span></span></li>
                    @else
                        <li @if ($entry['extra']) data-extra @endif><a class="ui-pagination-link hit-area press" href="{{ $urlFor($entry['page']) }}" aria-label="{{ __('ds_data.page_number', ['page' => $entry['page']]) }}">{{ $entry['page'] }}</a></li>
                    @endif
                @endforeach
            @endif

            <li>
                @if ($current < $last)
                    <a class="ui-pagination-link hit-area press" href="{{ $urlFor($current + 1) }}" rel="next" aria-label="{{ __('ds.next') }}">
                        @if ($variant === 'simple')
                            <span>{{ __('ds.next') }}</span>
                        @endif
                        <x-ui.icon name="chevron-right" size="sm" />
                    </a>
                @else
                    <span class="ui-pagination-link" aria-hidden="true" data-disabled>
                        @if ($variant === 'simple')
                            <span>{{ __('ds.next') }}</span>
                        @endif
                        <x-ui.icon name="chevron-right" size="sm" />
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
