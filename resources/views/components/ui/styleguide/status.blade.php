{{-- Bileşen durumu rozeti (kararlı, yedek, deneysel, kullanımdan kalkacak). Props: status (ComponentStatus). --}}
@use('App\Support\DesignSystem\ComponentStatus')

@props(['status'])

<x-ui.badge size="sm" :variant="match ($status) {
    ComponentStatus::Stable => 'success',
    ComponentStatus::Reserve => 'secondary',
    ComponentStatus::Experimental => 'info',
    ComponentStatus::Deprecated => 'warning',
}" {{ $attributes }}>{{ __('ds_catalog.status.'.$status->value) }}</x-ui.badge>
