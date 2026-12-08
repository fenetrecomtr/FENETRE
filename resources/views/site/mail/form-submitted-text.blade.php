{{--
    Yeni site formu kaydı bildirimi: düz metin karşılığı (HTML görüntülemeyen istemciler için). Aynı veri ve metinler;
    biçimlendirme yoktur, değerler denetim karakterlerinden arındırılmıştır (`FormSubmittedMail::cleanText()`).
--}}
{!! $brand !!}

{!! __('site_ops.mail.title', ['form' => $form]) !!}

{!! __('site_ops.mail.intro', ['form' => $form]) !!}

{!! __('site_ops.mail.sections.details') !!}
@foreach ($rows as [$label, $value])
- {!! $label !!}: {!! \App\Site\Forms\FormSubmittedMail::cleanText($value) !!}
@endforeach

{!! __('site_ops.mail.sections.message') !!}
{!! \App\Site\Forms\FormSubmittedMail::cleanText($body, multiline: true) !!}

@if ($panelUrl)
{!! __('site_ops.mail.open') !!}: {!! $panelUrl !!}

@endif
{!! __('site_ops.mail.reply_hint') !!}
{!! __('site_ops.mail.reference', ['reference' => $reference]) !!}

© {{ $year }} {!! $brand !!}. {!! __('site_ops.mail.notice') !!}
