{{--
    Geçersiz, süresi dolmuş, iptal edilmiş ya da başkasına ait bağlantı: nedeni ayırt ettirmeyen tek 403 sayfası.
    Ziyaretçiye yeni bağlantı isteyebileceği "Taleplerimi bul" formu sunulur.
--}}
@extends('support.layouts.app')

@section('content')
    <x-ui.page-header :title="$pageTitle" :description="$pageDescription" :breadcrumbs="$crumbs" />

    <div class="ui-page-body">
        <div class="ui-measure">
            <livewire:support.lookup-form />
        </div>
    </div>
@endsection
