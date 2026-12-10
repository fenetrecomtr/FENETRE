{{--
    Talep konuşma akışı. Değişkenler: $ticket (App\Models\Support\Ticket), $entries (TicketTimeline::for çıktısı).
    İleti HTML'i yazılırken ve burada iki kez temizlenir (EmailSanitizer); ham HTML asla doğrudan basılmaz.
--}}
@php
    use App\Enums\Support\MessageAuthorType;
    use App\Enums\Support\MessageKind;
    use App\Filament\Resources\Support\Tickets\SlaPresenter;
    use App\Services\Support\EmailSanitizer;
    use Illuminate\Support\Number;

    $sanitizer = app(EmailSanitizer::class);
    $sla = SlaPresenter::summary($ticket);
    $canSplit = auth()->user()->can('merge', $ticket) && $ticket->status->isOpenState();
    $firstMessageId = $entries->first(fn (array $entry): bool => $entry['kind'] === 'message')['message']->id ?? null;
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-2">
        <x-filament::badge :color="$ticket->status->getColor()">{{ $ticket->status->getLabel() }}</x-filament::badge>
        <x-filament::badge :color="$ticket->priority->getColor()">{{ $ticket->priority->getLabel() }}</x-filament::badge>
        @if ($ticket->is_spam)
            <x-filament::badge color="danger">{{ __('support_panel.fields.spam') }}</x-filament::badge>
        @endif
        @if ($ticket->trashed())
            <x-filament::badge color="gray">{{ __('support_panel.tabs.trash') }}</x-filament::badge>
        @endif
        @if ($sla)
            <x-filament::badge :color="$sla['color']" :icon="\Filament\Support\Icons\Heroicon::OutlinedClock">
                {{ $sla['target'] ? __('support_panel.sla.'.$sla['target']) . ': ' : '' }}{{ $sla['label'] }}
            </x-filament::badge>
        @endif
        <span class="text-sm text-gray-500 dark:text-gray-400">{{ $ticket->assignee?->name ?? __('support_panel.fields.unassigned') }}</span>
    </div>

    <ol class="space-y-3" aria-label="{{ __('support_panel.conversation.title') }}">
        @forelse ($entries as $entry)
            @if ($entry['kind'] === 'event')
                <li class="flex items-center gap-2 px-2 text-xs text-gray-500 dark:text-gray-400">
                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedBolt" class="h-4 w-4 shrink-0" />
                    <span>{{ $entry['text'] }}@if ($entry['actor']) — {{ $entry['actor'] }}@endif</span>
                    <span class="ms-auto shrink-0">{{ $entry['at']->diffForHumans() }}</span>
                </li>
            @else
                @php
                    $message = $entry['message'];
                    $isNote = $message->kind === MessageKind::Note;
                    $isAgent = $message->author_type === MessageAuthorType::Agent;
                @endphp
                <li @class([
                    'rounded-lg border p-4',
                    'border-warning-300 bg-warning-50 dark:border-warning-500/40 dark:bg-warning-500/10' => $isNote,
                    'border-primary-200 bg-primary-50/40 dark:border-white/10 dark:bg-white/5' => ! $isNote && $isAgent,
                    'border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900' => ! $isNote && ! $isAgent,
                ])>
                    <div class="mb-2 flex flex-wrap items-center gap-2 text-sm">
                        @if ($isNote)
                            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedLockClosed" class="h-4 w-4 text-warning-600" />
                        @endif
                        <span class="font-medium text-gray-950 dark:text-white">{{ $message->author_name }}</span>
                        @if ($message->author_email && ! $isAgent)
                            <span class="text-gray-500 dark:text-gray-400">&lt;{{ $message->author_email }}&gt;</span>
                        @endif
                        <x-filament::badge size="sm" :color="$isNote ? 'warning' : ($isAgent ? 'primary' : 'gray')">
                            {{ $isNote ? __('support_panel.conversation.team_only') : $message->author_type->getLabel() }}
                        </x-filament::badge>
                        <time class="ms-auto text-xs text-gray-500 dark:text-gray-400" datetime="{{ $message->created_at->toIso8601String() }}" title="{{ $message->created_at->isoFormat('LLL') }}">{{ $message->created_at->diffForHumans() }}</time>
                    </div>

                    @if ($message->redacted_at)
                        <p class="text-sm italic text-gray-500">{{ __('support_panel.conversation.redacted') }}</p>
                    @elseif ($message->body_html)
                        <div class="fi-prose max-w-none break-words">{!! $sanitizer->sanitize($message->body_html) !!}</div>
                    @else
                        <p class="whitespace-pre-line break-words text-sm text-gray-950 dark:text-white">{{ $message->body_text }}</p>
                    @endif

                    @if ($message->media->isNotEmpty())
                        <ul class="mt-3 flex flex-wrap gap-2">
                            @foreach ($message->media as $media)
                                <li>
                                    <button type="button" wire:click="downloadAttachment({{ $media->id }})"
                                        class="flex items-center gap-2 rounded-md border border-gray-200 px-2 py-1 text-xs hover:bg-gray-50 dark:border-white/10 dark:hover:bg-white/5">
                                        <x-filament::icon :icon="str_starts_with($media->mime_type, 'image/') ? \Filament\Support\Icons\Heroicon::OutlinedPhoto : \Filament\Support\Icons\Heroicon::OutlinedPaperClip" class="h-4 w-4" />
                                        <span class="max-w-48 truncate">{{ $media->file_name }}</span>
                                        <span class="text-gray-500">{{ Number::fileSize($media->size) }}</span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($canSplit && $message->kind === MessageKind::Reply && $message->author_type === MessageAuthorType::Requester && $message->id !== $firstMessageId)
                        <div class="mt-2 text-end">
                            <button type="button" wire:click="mountAction('split', { message: {{ $message->id }} })" class="text-xs text-gray-500 hover:underline dark:text-gray-400">
                                {{ __('support_panel.actions.split') }}
                            </button>
                        </div>
                    @endif
                </li>
            @endif
        @empty
            <li class="text-sm text-gray-500 dark:text-gray-400">{{ __('support_panel.conversation.empty') }}</li>
        @endforelse
    </ol>
</div>
