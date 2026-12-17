{{--
    Prose: CMS/Markdown'dan gelen serbest HTML'i (h2-h4, p, ul, ol, a, blockquote, code, pre, table, img) okunur ve kompakt gösterir.
    Kullanım: <x-ui.prose>{!! $icerikHtml !!}</x-ui.prose>   (HTML çağıran tarafından arındırılmış olmalıdır)
    Props: size base (14px) | sm (13px); measure  true ise metin ölçüsünü (`--measure-text`) uygular; ölçü varsayılan olarak sınırsızdır, metin kabın tamamını kullanır
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'size' => 'base',
    'measure' => false,
])

<div {{ $attributes->merge(['class' => 'ui-prose', 'data-size' => DataVariants::for('prose')->size($size), 'data-measure' => $measure ? true : null]) }}>
    {{ $slot }}
</div>
