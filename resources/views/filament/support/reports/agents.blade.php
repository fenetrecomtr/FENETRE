{{-- Ajan performans tablosu. Veri: $this->rows(). --}}
<x-filament-widgets::widget>
    <x-filament::section :heading="__('support_portal.reports.agents.heading')">
        @php($rows = $this->rows())

        @if ($rows === [])
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('support_portal.reports.agents.empty') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-gray-200 text-sm dark:divide-white/10">
                    <caption class="sr-only">{{ __('support_portal.reports.agents.heading') }}</caption>
                    <thead>
                        <tr class="text-start text-gray-500 dark:text-gray-400">
                            <th scope="col" class="py-2 pe-4 text-start font-medium">{{ __('support_portal.reports.agents.agent') }}</th>
                            <th scope="col" class="px-4 py-2 text-end font-medium">{{ __('support_portal.reports.agents.resolved') }}</th>
                            <th scope="col" class="px-4 py-2 text-end font-medium">{{ __('support_portal.reports.agents.first_response') }}</th>
                            <th scope="col" class="px-4 py-2 text-end font-medium">{{ __('support_portal.reports.agents.reopen_rate') }}</th>
                            <th scope="col" class="px-4 py-2 text-end font-medium">{{ __('support_portal.reports.agents.csat') }}</th>
                            <th scope="col" class="py-2 ps-4 text-end font-medium">{{ __('support_portal.reports.agents.open_load') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($rows as $row)
                            <tr>
                                <th scope="row" class="py-2 pe-4 text-start font-medium">{{ $row['agent'] }}</th>
                                <td class="px-4 py-2 text-end tabular-nums">{{ $row['resolved'] }}</td>
                                <td class="px-4 py-2 text-end tabular-nums">{{ $row['first_response'] }}</td>
                                <td class="px-4 py-2 text-end tabular-nums">{{ $row['reopen'] }}</td>
                                <td class="px-4 py-2 text-end tabular-nums">{{ $row['csat'] }}</td>
                                <td class="py-2 ps-4 text-end tabular-nums">{{ $row['open_load'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
