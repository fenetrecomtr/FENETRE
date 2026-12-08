{{--
    Arama sonucu önizlemesi: SEO alanları boşsa içerik başlığına/özetine düşer; uzunluk sayaçları
    Google'ın kırpma sınırlarına (başlık ~60, açıklama ~160 karakter) göre uyarır.
--}}
@php
    $seoTitle = "\$wire.data.seo.{$locale}.title";
    $seoDescription = "\$wire.data.seo.{$locale}.description";
    $fallbackTitle = "\$wire.data.{$titlePath}";
@endphp

<div
    x-data="{
        get title() { return ({{ $seoTitle }} || {{ $fallbackTitle }} || '').toString() },
        get description() { return ({{ $seoDescription }} || '').toString() },
    }"
    class="space-y-1 rounded-lg border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-white/5"
>
    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ __('cms_panel.seo.preview') }}</p>
    <p class="truncate text-lg text-blue-700 dark:text-blue-400" x-text="title || @js(__('cms_panel.seo.preview_empty_title'))"></p>
    <p class="line-clamp-2 text-sm text-gray-600 dark:text-gray-300" x-text="description || @js(__('cms_panel.seo.preview_empty_description'))"></p>
    <div class="flex gap-4 pt-1 text-xs">
        <span :class="title.length > 60 || (title.length > 0 && title.length < 30) ? 'text-warning-600' : 'text-success-600'">
            {{ __('cms_panel.seo.title_length') }}: <span x-text="title.length"></span>/60
        </span>
        <span :class="description.length > 160 || (description.length > 0 && description.length < 70) ? 'text-warning-600' : 'text-success-600'">
            {{ __('cms_panel.seo.description_length') }}: <span x-text="description.length"></span>/160
        </span>
    </div>
</div>
