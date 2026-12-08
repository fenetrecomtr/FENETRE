{{-- Profil sayfası: kullanıcının açık oturumları. Oturum kimliği gösterilmez; yalnızca cihaz, IP ve son etkinlik. --}}
<div class="fi-profile-sessions">
    <p class="mb-3 text-sm text-gray-500 dark:text-gray-400">{{ __('profile.sessions.description') }}</p>

    <ul class="divide-y divide-gray-200 dark:divide-white/10">
        @foreach ($sessions as $session)
            <li class="flex items-center justify-between gap-4 py-2 text-sm">
                <span class="font-medium text-gray-950 dark:text-white">
                    {{ $session['device'] }}
                    @if ($session['current'])
                        <span class="ms-2 text-xs font-normal text-gray-500 dark:text-gray-400">{{ __('profile.sessions.current') }}</span>
                    @endif
                </span>
                <span class="text-gray-500 dark:text-gray-400">
                    {{ $session['ip'] }} &middot; {{ $session['last_active']->diffForHumans() }}
                </span>
            </li>
        @endforeach
    </ul>
</div>
