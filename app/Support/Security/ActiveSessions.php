<?php

namespace App\Support\Security;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Kullanıcının açık oturumları (`sessions` tablosu): listeleme ve "diğer oturumları kapat".
 * Oturum kimliği arayüze verilmez; liste yalnızca insanın tanıyacağı bilgileri (cihaz, IP, son etkinlik) taşır.
 */
final class ActiveSessions
{
    /**
     * Kullanıcının açık oturumları, en son etkin olan önce.
     *
     * @return Collection<int, array{ip: string|null, device: string, last_active: Carbon, current: bool}>
     */
    public static function for(User $user, string $currentSessionId): Collection
    {
        return DB::table(self::table())
            ->where('user_id', $user->getKey())
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn (object $row): array => [
                'ip' => is_string($row->ip_address) ? $row->ip_address : null,
                'device' => self::describe((string) $row->user_agent),
                'last_active' => Carbon::createFromTimestamp((int) $row->last_activity),
                'current' => $row->id === $currentSessionId,
            ]);
    }

    /** Geçerli oturum dışındaki tüm oturumları kapatır ve "beni hatırla" belirtecini yeniler; kapatılan sayısını döndürür. */
    public static function revokeOthers(User $user, string $currentSessionId): int
    {
        $closed = DB::table(self::table())
            ->where('user_id', $user->getKey())
            ->where('id', '!=', $currentSessionId)
            ->delete();

        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        return $closed;
    }

    /** Tarayıcı ve işletim sistemini kaba bir kalıpla ("Chrome / macOS") adlandırır; tanınmazsa "Bilinmeyen". */
    private static function describe(string $userAgent): string
    {
        $browser = collect([
            'Edg' => 'Edge', 'OPR' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari',
        ])->first(fn (string $name, string $needle): bool => str_contains($userAgent, $needle));

        $system = collect([
            'iPhone' => 'iOS', 'iPad' => 'iOS', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS X' => 'macOS', 'Linux' => 'Linux',
        ])->first(fn (string $name, string $needle): bool => str_contains($userAgent, $needle));

        return collect([$browser, $system])->filter()->whenEmpty(fn () => collect([__('profile.sessions.unknown')]))->implode(' / ');
    }

    private static function table(): string
    {
        return (string) config('session.table', 'sessions');
    }
}
