<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ayrıcalıklı roller (`config('security.mfa_required_roles')`: Sahip, Yönetici) için boşta kalma süresi:
 * `config('security.idle_timeout_minutes')` boyunca etkinlik göstermeyen oturum kapatılır. Açık unutulmuş bir
 * yönetici oturumunun ele geçirilmesini sınırlar.
 *
 * Etkinlik, kullanıcı kaynaklı isteklerdir. Arka planda kendiliğinden gelen yoklamalar (bildirim sorgusu gibi
 * yalnızca `$refresh` çağıran Livewire istekleri) süreyi uzatmaz; yoksa açık sekme oturumu sonsuza dek canlı tutardı.
 */
class EnforceIdleTimeout
{
    private const SESSION_KEY = 'idle_last_activity';

    public function handle(Request $request, Closure $next): Response
    {
        $user = Filament::auth()->user();
        $timeout = max(0, (int) config('security.idle_timeout_minutes')) * 60;

        if (! $user instanceof User || $timeout === 0 || ! in_array($user->role->value, (array) config('security.mfa_required_roles'), true)) {
            return $next($request);
        }

        $lastActivity = $request->session()->get(self::SESSION_KEY);

        if (is_int($lastActivity) && now()->getTimestamp() - $lastActivity > $timeout) {
            Filament::auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->to(Filament::getLoginUrl());
        }

        if (! $this->isBackgroundPoll($request)) {
            $request->session()->put(self::SESSION_KEY, now()->getTimestamp());
        }

        return $next($request);
    }

    /** Yalnızca `$refresh` çağıran ve alan güncellemesi taşımayan Livewire isteği kendiliğinden bir yoklamadır. */
    private function isBackgroundPoll(Request $request): bool
    {
        if (! $request->headers->has('X-Livewire')) {
            return false;
        }

        $components = (array) $request->input('components', []);

        if ($components === []) {
            return false;
        }

        foreach ($components as $component) {
            if (! empty($component['updates'])) {
                return false;
            }

            foreach ((array) ($component['calls'] ?? []) as $call) {
                if (($call['method'] ?? null) !== '$refresh') {
                    return false;
                }
            }
        }

        return true;
    }
}
