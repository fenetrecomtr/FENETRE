{{--
    Klavye kısayolları yardım penceresi ("?" ile açılır).
    Dosya, panel temasının Tailwind taramasına (resources/views/filament/**) dahil olduğu için bu klasörde durur.
--}}
<x-filament::modal
    id="shortcuts-help"
    width="2xl"
    :heading="__('shortcuts.title')"
    :close-button="true"
>
    <div class="space-y-6" data-shortcuts-help>
        @foreach ($groups as $category => $shortcuts)
            <section aria-labelledby="shortcuts-group-{{ $category }}">
                <h3 id="shortcuts-group-{{ $category }}" class="mb-2 text-sm font-semibold text-gray-950 dark:text-white">
                    {{ \App\Support\Shortcuts\ShortcutCategory::from($category)->label() }}
                </h3>

                <dl class="divide-y divide-gray-200 dark:divide-white/10">
                    @foreach ($shortcuts as $shortcut)
                        <div class="flex items-center justify-between gap-4 py-2 text-sm">
                            <dt class="text-gray-700 dark:text-gray-300">{{ $shortcut->label() }}</dt>
                            <dd class="flex shrink-0 items-center gap-1.5">
                                @foreach ($shortcut->keyCaps() as $step)
                                    @if (! $loop->first)
                                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ __('shortcuts.then') }}</span>
                                    @endif

                                    <span class="inline-flex items-center gap-1">
                                        @foreach ($step as $cap)
                                            <kbd
                                                data-shortcut-key="{{ $cap['token'] }}"
                                                class="rounded border border-gray-300 bg-gray-50 px-1.5 py-0.5 font-mono text-xs text-gray-800 dark:border-white/20 dark:bg-white/5 dark:text-gray-200"
                                            >{{ $cap['text'] }}</kbd>
                                        @endforeach
                                    </span>
                                @endforeach
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endforeach

        <p class="text-xs text-gray-500 dark:text-gray-400">
            {{ __('shortcuts.sequence_hint') }}
            {{ __('shortcuts.hint') }}
        </p>
    </div>
</x-filament::modal>
