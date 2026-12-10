{{-- "Önce / Sonra" değişiklik tablosu: $getState() = alan => [old, new] --}}
@php($changes = $getState() ?? [])

@if ($changes === [])
    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('activity.no_changes') }}</p>
@else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-start text-gray-500 dark:text-gray-400">
                    <th class="py-2 pe-4 text-start font-medium">{{ __('activity.fields.field') }}</th>
                    <th class="py-2 pe-4 text-start font-medium">{{ __('activity.fields.before') }}</th>
                    <th class="py-2 text-start font-medium">{{ __('activity.fields.after') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                @foreach ($changes as $field => $values)
                    <tr>
                        <td class="py-2 pe-4 align-top font-mono">{{ $field }}</td>
                        <td class="py-2 pe-4 align-top break-words text-danger-600 dark:text-danger-400">{{ \Illuminate\Support\Str::limit($values['old'], 300) }}</td>
                        <td class="py-2 align-top break-words text-success-600 dark:text-success-400">{{ \Illuminate\Support\Str::limit($values['new'], 300) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
