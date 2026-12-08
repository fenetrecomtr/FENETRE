{{--
    Geçmiş: siparişler, ödemeler, iadeler ve plan değişiklikleri tek zaman çizelgesinde (en yeni önde).
    Veri: $customer, $account, $pages (`PortalTimeline::page()` sayfalayıcısı).
--}}
@extends('billing.portal.layout')

@section('account')
    <x-ui.page-header :title="__('site_customer_area.history.title')" :description="__('site_customer_area.history.intro')" :breadcrumbs="$crumbs" />

    <div class="ui-page-body">
        @include('billing.portal.partials.flash')

        @if ($pages->total() === 0)
            <x-ui.empty-state variant="dashed" as="h2" icon="clock" :title="__('site_customer_area.history.empty_title')" :description="__('site_customer_area.history.empty_text')" />
        @else
            <x-ui.timeline variant="icon">
                @foreach ($pages->items() as $entry)
                    <x-ui.timeline.item
                        :title="$entry['title']"
                        :description="$entry['description']"
                        :time="$entry['time']"
                        :datetime="$entry['iso']"
                        :status="$entry['status']"
                        :icon="$entry['icon']"
                    />
                @endforeach
            </x-ui.timeline>
            <x-ui.pagination :paginator="$pages" />
        @endif
    </div>
@endsection
