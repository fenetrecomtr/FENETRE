{{--
    Yazı bilgisi satırı: yayın tarihi, (varsa) güncelleme tarihi ve okuma süresi. Blog akışı, yazı sayfası ve ilgili yazı kartları
    bu bileşeni kullanır; tarih biçimi dile göre tek kaynaktan gelir (`ds_sections_b.blog_date_format`, Carbon isoFormat). Başa ek öğe (yazar vb.) varsayılan slota konur.
    Kullanım: <x-ui.post-meta :published="$post->publishedAt" :minutes="$post->readingMinutes" />
    Props: published  yayın anı (Carbon); updated  son değişiklik anı (yalnız yayından farklı gündeyse gösterilir);
           minutes  okuma süresi (dk); size  xs (varsayılan) | sm
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'published' => null,
    'updated' => null,
    'minutes' => null,
    'size' => 'xs',
])

@php
    $size = DataVariants::for('post-meta')->size($size);
    $dateFormat = __('ds_sections_b.blog_date_format');
@endphp

<div {{ $attributes->class(['ui-post-meta']) }} data-size="{{ $size }}">
    {{ $slot }}

    @if ($published)
        {{-- Yalnız gün gösterildiği için makine okunur değer de yalnız gündür (saat dilimi kaymasıyla yanlış gün okunmaz). --}}
        <time datetime="{{ $published->toDateString() }}">{{ $published->isoFormat($dateFormat) }}</time>

        @if ($updated && $updated->toDateString() !== $published->toDateString())
            <span>{{ __('ds_sections_b.blog_updated', ['date' => $updated->isoFormat($dateFormat)]) }}</span>
        @endif
    @endif

    @if ($minutes)
        <span>{{ __('ds_sections_b.blog_read_time', ['minutes' => $minutes]) }}</span>
    @endif
</div>
