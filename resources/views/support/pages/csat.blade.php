{{--
    Memnuniyet anketi: 1-5 puan (JS'siz radyo düğmeleri) ve isteğe bağlı yorum. Sayfayı açmak puan kaydetmez;
    puan yalnız bu formun gönderimiyle yazılır. Veri: $ticketNumber, $preselected (1-5|null), $commentLimit (karakter sayısı), $commentLimitLabel (dilin sayı yazımı).
--}}
@extends('support.layouts.app')

@section('content')
    <x-ui.page-header :title="$pageTitle" :description="$pageDescription" :breadcrumbs="$crumbs">
        @if ($ticketNumber)
            <x-slot:meta><span>{{ __('site_support_status.support.csat.ticket', ['number' => $ticketNumber]) }}</span></x-slot:meta>
        @endif
    </x-ui.page-header>

    <div class="ui-page-body">
        <div class="ui-measure">
            <x-ui.form :action="route('support.portal.csat.store', ['token' => request()->route('token')])">
                <x-ui.error-summary :errors="$errors" :fields="['rating' => 'support-rating', 'comment' => 'support-csat-comment']" />

                <x-ui.rating
                    id="support-rating"
                    name="rating"
                    :label="__('site_support_status.support.csat.question')"
                    :value="old('rating', $preselected)"
                    :low="__('site_support_status.support.csat.scale.low')"
                    :high="__('site_support_status.support.csat.scale.high')"
                    :error="$errors->first('rating')"
                    required
                />

                <x-ui.field for="support-csat-comment" :label="__('site_support_status.support.csat.comment')" :help="__('site_support_status.support.csat.comment_help', ['max' => $commentLimitLabel])" :error="$errors->first('comment')" optional>
                    <x-ui.character-count id="support-csat-comment" :max="$commentLimit" name="comment" rows="4">{{ old('comment') }}</x-ui.character-count>
                </x-ui.field>

                <div class="ui-actions">
                    <x-ui.button type="submit" icon="paper-airplane">{{ __('site_support_status.support.csat.submit') }}</x-ui.button>
                </div>
            </x-ui.form>
        </div>
    </div>
@endsection
