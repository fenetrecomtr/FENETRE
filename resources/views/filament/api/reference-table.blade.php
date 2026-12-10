{{--
    API başvuru tablosu (kapsamlar ve uçlar): sütun başlıkları çevrilir, ilk sütunlar kod biçiminde gösterilir.
    Değişkenler: $columns (başlık listesi), $rows (satır başına hücre listesi), $codeColumns (kod biçimindeki sütun sayısı).
--}}
<div class="overflow-x-auto">
    <table class="w-full divide-y divide-gray-200 text-start text-sm dark:divide-white/10">
        <thead>
            <tr>
                @foreach ($columns as $label)
                    <th scope="col" class="px-2 py-2 text-start text-xs font-medium text-gray-500 dark:text-gray-400">{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
            @foreach ($rows as $cells)
                <tr>
                    @foreach ($cells as $cell)
                        <td class="px-2 py-2 text-gray-950 dark:text-white">
                            @if ($loop->index < $codeColumns)
                                <code>{{ $cell }}</code>
                            @else
                                {{ $cell }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
