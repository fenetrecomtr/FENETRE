<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Oturum açmış kullanıcının son etkinlik zamanını en çok dakikada bir günceller (olay ve günlük üretmeden). */
class TrackLastActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ($user->last_active_at === null || $user->last_active_at->diffInSeconds(now(), true) >= 60)) {
            User::query()->whereKey($user->getKey())->update(['last_active_at' => now()]);
            $user->last_active_at = now();
            $user->syncOriginalAttribute('last_active_at');
        }

        return $next($request);
    }
}
