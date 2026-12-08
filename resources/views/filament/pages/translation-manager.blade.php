{{-- Çeviri Yönetimi: dil başına eksik çeviri rozetleri (tıklanınca tabloyu süzer) ve çeviri tablosu. --}}
<x-filament-panels::page>
    <div class="flex flex-wrap items-center gap-2">
        @foreach ($this->getMissingCounts() as $locale => $count)
            <x-filament::badge
                tag="button"
                type="button"
                :color="$count > 0 ? 'danger' : 'success'"
                wire:click="$set('tableFilters.missing_locale.value', '{{ $locale }}')"
            >
                {{ \App\Support\Lang\Locales::markedSentence($count > 0 ? 'translations.stats.missing' : 'translations.stats.complete', $locale, ['count' => $count]) }}
            </x-filament::badge>
        @endforeach
    </div>

    {{ $this->table }}
</x-filament-panels::page>
