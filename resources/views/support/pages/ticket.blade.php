{{--
    Talep sayfası: başlıkta konu, altında canlı bölüm (yazışma, yanıt formu, talep bilgileri). Dinamik her şey Livewire
    bileşenindedir; kimlik jetonu çerezden gelir ve bileşene kilitli geçirilir. Veri: $ticket, $token.
--}}
@extends('support.layouts.app')

@section('content')
    <x-ui.page-header :title="$ticket->subject" :breadcrumbs="$crumbs">
        <x-slot:meta>
            <span>{{ $ticket->ticket_no }}</span>
        </x-slot:meta>
    </x-ui.page-header>

    <div class="ui-page-body">
        <livewire:support.portal-reply-form :ticket="$ticket" :token="$token" />
    </div>
@endsection
