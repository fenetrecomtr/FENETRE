{{--
    Yüklenen liste: liste yerine iskelet satırları ve tek bir "Yükleniyor" durumu. Props: rows (satır sayısı)
--}}
@props(['rows' => 3])

<div {{ $attributes->merge(['class' => 'ui-list-loading', 'aria-busy' => 'true']) }}>
    <span class="ui-sr-only" role="status">{{ __('ds_data.loading') }}</span>
    @for ($row = 0; $row < max(1, (int) $rows); $row++)
        <x-ui.skeleton shape="text" :lines="2" />
    @endfor
</div>
