{{--
    Düzenleme sayfasındaki yayın durumu paneli: her dil için durum, yayın ve zamanlama tarihi.
    Değişkenler: $record (sayfa/yazı/profil modeli; dil satırları `translations` ilişkisindedir).
--}}
@php
    $rows = $record?->translations->keyBy('locale') ?? collect();
@endphp

<ul class="divide-y divide-gray-100 text-sm dark:divide-white/10">
    @foreach (config('locales.supported') as $locale => $language)
        @php($row = $rows->get($locale))
        <li class="flex items-center justify-between gap-3 py-2">
            <span class="font-medium">{{ $language }}</span>
            @if ($row)
                <span class="text-right">
                    <x-filament::badge size="sm" :color="match ($row->status->value) {
                        'published' => 'success',
                        'scheduled' => 'info',
                        'archived' => 'warning',
                        default => 'gray',
                    }">{{ $row->status->label() }}</x-filament::badge>
                    @if ($row->scheduled_at)
                        <span class="block text-xs text-gray-500">{{ $row->scheduled_at->translatedFormat('d.m.Y H:i') }}</span>
                    @elseif ($row->published_at)
                        <span class="block text-xs text-gray-500">{{ $row->published_at->translatedFormat('d.m.Y H:i') }}</span>
                    @endif
                    @if (isset($row->reading_minutes))
                        <span class="block text-xs text-gray-500">{{ __('cms_panel.posts.reading_minutes', ['minutes' => $row->reading_minutes]) }}</span>
                    @endif
                </span>
            @else
                <span class="text-xs text-gray-400">{{ __('cms_panel.status.missing') }}</span>
            @endif
        </li>
    @endforeach
</ul>
