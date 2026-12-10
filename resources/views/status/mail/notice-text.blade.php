{{-- Durum sayfası aboneliği iletisi (düz metin). Değişkenler `notice.blade.php` ile aynıdır. Düz metinde HTML bağlamı yoktur: imzalı bağlantılardaki `&` kaçışlanmaz. --}}
{!! __('monitoring_status.mail.heading.'.$kind, ['site' => $site]) !!}

@if ($kind === 'confirm')
{!! __('monitoring_status.mail.confirm_body', ['site' => $site]) !!}

{!! $confirmUrl !!}

{!! __('monitoring_status.mail.confirm_ignore') !!}
@elseif ($incident)
{!! $incident->title !!} - {!! $incident->stageLabel !!}
@if ($incident->updates !== [] && $incident->updates[0]->body)

{!! $incident->updates[0]->body !!}
@endif

{!! $incidentUrl !!}
@elseif ($maintenance)
{!! $maintenance->message !!}

{{ $maintenance->start->utc()->isoFormat('LLL') }} - {{ $maintenance->end->utc()->isoFormat('LLL') }} UTC
@endif
@if ($kind !== 'confirm')

{!! $statusUrl !!}

{!! __('monitoring_status.mail.footer', ['site' => $site]) !!}
{!! __('monitoring_status.mail.unsubscribe') !!}: {!! $unsubscribeUrl !!}
@endif
