{{--
    Dil başına yayın durumu rozetleri (TR EN DE FR NL). Dili olmayan içerik soluk "yok" rozetiyle gösterilir.
    Değişkenler: $translations (dil satırı koleksiyonu).
--}}
@php
    use App\Enums\Cms\PublishStatus;

    $rows = collect($translations)->keyBy('locale');
    $colors = [
        PublishStatus::Published->value => 'success',
        PublishStatus::Scheduled->value => 'info',
        PublishStatus::Draft->value => 'gray',
        PublishStatus::Archived->value => 'warning',
    ];
@endphp

<div class="flex flex-wrap gap-1">
    @foreach (array_keys(config('locales.supported')) as $locale)
        @php($row = $rows->get($locale))
        <x-filament::badge
            :color="$row ? ($colors[$row->status->value] ?? 'gray') : 'gray'"
            size="sm"
            :tooltip="$row ? $row->status->label() : __('cms_panel.status.missing')"
            :class="$row ? '' : 'opacity-40'"
        >
            {{ strtoupper($locale) }}
        </x-filament::badge>
    @endforeach
</div>
