{{--
    Yeni site formu kaydı bildirimi (iç e-posta, Markdown bileşenleri üstünde). Metinler `site_ops.mail.*`; renk ve ölçü
    `theme.css` (tasarım sistemi token'larının e-posta karşılığı). Üst bilgi ve alt bilgi markadan gelir (panelden girilen site adı).
    Ziyaretçiden gelen her değer `FormSubmittedMail::escapeMarkdown()` ile kaçışlanır: kayıt içeriği e-postada biçimlendirme, bağlantı ya
    da HTML olarak yorumlanamaz. Düz metin karşılığı `form-submitted-text.blade.php`'dir.
    Markdown'da 4 boşluklu girinti kod bloğu sayılır; bu yüzden gövde girintisiz yazılır.
--}}
<x-mail::layout>
<x-slot:header>
<x-mail::header :url="$home">
{{ $brand }}
</x-mail::header>
</x-slot:header>

# {{ __('site_ops.mail.title', ['form' => $form]) }}

{{ __('site_ops.mail.intro', ['form' => $form]) }}

## {{ __('site_ops.mail.sections.details') }}

<x-mail::table>
| {{ __('site_ops.mail.field') }} | {{ __('site_ops.mail.value') }} |
|:--|:--|
@foreach ($rows as [$label, $value])
| {{ $label }} | {!! \App\Site\Forms\FormSubmittedMail::escapeMarkdown($value) !!} |
@endforeach
</x-mail::table>

## {{ __('site_ops.mail.sections.message') }}

<x-mail::panel>
{!! \App\Site\Forms\FormSubmittedMail::escapeMarkdown($body, multiline: true) !!}
</x-mail::panel>

@if ($panelUrl)
<x-mail::button :url="$panelUrl">
{{ __('site_ops.mail.open') }}
</x-mail::button>
@endif

{{ __('site_ops.mail.reply_hint') }}

<x-slot:subcopy>
<x-mail::subcopy>
{{ __('site_ops.mail.reference', ['reference' => $reference]) }}
</x-mail::subcopy>
</x-slot:subcopy>

<x-slot:footer>
<x-mail::footer>
&copy; {{ $year }} {{ $brand }}. {{ __('site_ops.mail.notice') }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
