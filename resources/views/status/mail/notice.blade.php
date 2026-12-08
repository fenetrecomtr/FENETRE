{{--
    Durum sayfası aboneliği iletisi (Markdown e-posta bileşenleri üstünde): onay isteği ve olay/bakım bildirimleri. Renk ve ölçü
    site e-postalarıyla ortak `theme.css`'ten gelir. Metinler `monitoring_status.mail.*`; olay ve bakım metinleri yöneticinin yazdığı
    halka açık içeriktir ve yine de `escapeMarkdown()` ile kaçışlanır (e-postada biçimlendirme ya da bağlantı olarak yorumlanamaz).
    Düz metin karşılığı `notice-text.blade.php`. Markdown'da 4 boşluklu girinti kod bloğu sayılır; bu yüzden gövde girintisiz yazılır.
    Değişkenler: $kind, $site, $home, $year, $incident (IncidentView|null), $maintenance (MaintenanceView|null), $statusUrl, $confirmUrl, $unsubscribeUrl.
--}}
<x-mail::layout>
<x-slot:header>
<x-mail::header :url="$home">
{{ $site }}
</x-mail::header>
</x-slot:header>

# {{ __('monitoring_status.mail.heading.'.$kind, ['site' => $site]) }}

@if ($kind === 'confirm')
{{ __('monitoring_status.mail.confirm_body', ['site' => $site]) }}

<x-mail::button :url="$confirmUrl">
{{ __('monitoring_status.mail.confirm_button') }}
</x-mail::button>

{{ __('monitoring_status.mail.confirm_ignore') }}
@elseif ($incident)
**{!! \App\Site\Forms\FormSubmittedMail::escapeMarkdown($incident->title) !!}** &ndash; {{ $incident->stageLabel }}

@if ($incident->updates !== [] && $incident->updates[0]->body)
<x-mail::panel>
{!! \App\Site\Forms\FormSubmittedMail::escapeMarkdown($incident->updates[0]->body, multiline: true) !!}
</x-mail::panel>

@endif
<x-mail::button :url="$incidentUrl">
{{ __('monitoring_status.mail.view_incident') }}
</x-mail::button>
@elseif ($maintenance)
<x-mail::panel>
{!! \App\Site\Forms\FormSubmittedMail::escapeMarkdown($maintenance->message, multiline: true) !!}
</x-mail::panel>

{{ $maintenance->start->utc()->isoFormat('LLL') }} &ndash; {{ $maintenance->end->utc()->isoFormat('LLL') }} UTC
@endif

@if ($kind !== 'confirm')
<x-mail::button :url="$statusUrl" color="secondary">
{{ __('monitoring_status.mail.view_status') }}
</x-mail::button>

<x-slot:subcopy>
<x-mail::subcopy>
{{ __('monitoring_status.mail.footer', ['site' => $site]) }} [{{ __('monitoring_status.mail.unsubscribe') }}]({{ $unsubscribeUrl }})
</x-mail::subcopy>
</x-slot:subcopy>
@endif

<x-slot:footer>
<x-mail::footer>
&copy; {{ $year }} {{ $site }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
