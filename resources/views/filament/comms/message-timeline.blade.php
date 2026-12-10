{{-- Gönderim kaydının olay zaman çizelgesi (kuyruğa alındı, gönderildi, teslim edildi, sekti ...). --}}
@php
    $events = $getState()->events()->get();
@endphp

@if ($events->isEmpty())
    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('comms_panel.messages.timeline_empty') }}</p>
@else
    <ol class="flex flex-col gap-3">
        @foreach ($events as $event)
            <li class="flex items-start gap-3 text-sm">
                <time class="w-44 shrink-0 font-mono text-xs text-gray-500 dark:text-gray-400">{{ $event->occurred_at->format('Y-m-d H:i:s') }}</time>
                <div>
                    <p class="font-medium text-gray-950 dark:text-white">{{ $event->type->label() }}</p>
                    @if (filled($event->detail))
                        <p class="text-gray-600 dark:text-gray-300">{{ \App\Services\Comms\Transport\SmsFailure::describe($event->detail) }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
