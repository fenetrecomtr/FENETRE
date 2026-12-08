{{-- Sistem sağlığı şeridi: genel durum + durum başına denetim sayısı; sağlık sayfasına bağlanır. --}}
<x-filament-widgets::widget>
    @php($overview = $this->overview())
    <a
        wire:poll.30s
        href="{{ $overview['url'] }}"
        wire:navigate
        data-health-overview="{{ $overview['overall']->value }}"
        class="flex flex-wrap items-center gap-4 border border-gray-200 bg-white px-4 py-3 transition hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-600 dark:border-white/10 dark:bg-gray-900 dark:hover:bg-white/5"
    >
        <span class="size-2.5 shrink-0 rounded-full {{ $overview['overall']->dotClass() }}" aria-hidden="true"></span>
        <x-filament::icon :icon="$overview['overall']->getIcon()" class="size-5 shrink-0 text-gray-500" />
        <div class="font-semibold text-gray-950 dark:text-white">
            {{ __('ops_panel.health.widget.heading') }}:
            {{ $overview['checked'] ? $overview['overall']->getLabel() : __('ops_panel.health.not_checked') }}
        </div>
        <ul class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-600 dark:text-gray-300">
            @foreach (\App\Services\Ops\Health\HealthStatus::cases() as $status)
                <li class="inline-flex items-center gap-1.5">
                    <span class="size-2 rounded-full {{ $status->dotClass() }}" aria-hidden="true"></span>
                    {{ $overview['counts'][$status->value] ?? 0 }} {{ $status->getLabel() }}
                </li>
            @endforeach
        </ul>
    </a>
</x-filament-widgets::widget>
