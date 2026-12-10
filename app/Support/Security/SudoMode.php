<?php

namespace App\Support\Security;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Sudo modu: hassas eylemlerden önce parolanın yeniden doğrulanması. Doğrulama oturuma yazılır ve
 * `config('security.sudo_ttl_minutes')` dakika geçerlidir (sabit pencere, eylemlerle uzamaz).
 * Ele geçirilmiş açık bir oturumun kalıcı zarar vermesini sınırlar.
 *
 * Arayüz parola alanını gösterir, ama asıl zorunluluk sunucudadır: eylem gövdeleri `require()` çağırır,
 * bu yüzden modal atlanarak yapılan doğrudan Livewire çağrıları da reddedilir.
 */
final class SudoMode
{
    private const SESSION_KEY = 'sudo_confirmed_at';

    /** Parola doğrulama denemesi sınırı (dakikada). */
    private const MAX_ATTEMPTS = 5;

    /** Sudo penceresi şu an açık mı? */
    public static function isActive(): bool
    {
        $confirmedAt = session(self::SESSION_KEY);

        return is_int($confirmedAt) && now()->getTimestamp() - $confirmedAt < self::ttlSeconds();
    }

    /**
     * Pencere kapalıysa istisna fırlatır (eylem gövdelerinin ilk satırı).
     *
     * @throws AuthorizationException
     */
    public static function require(): void
    {
        if (! self::isActive()) {
            throw new AuthorizationException(__('security.sudo.required'));
        }
    }

    /**
     * Parolayı doğrular; doğruysa pencereyi açar. Başarılı ve başarısız denemeler güvenlik günlüğüne yazılır
     * (parola içeriği asla yazılmaz). Dakikada en çok 5 deneme yapılabilir.
     */
    public static function confirm(User $user, string $password): bool
    {
        $throttleKey = 'sudo:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            SecurityLog::security('sudo_throttled', $user);

            return false;
        }

        if (! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey);
            SecurityLog::security('sudo_failed', $user);

            return false;
        }

        RateLimiter::clear($throttleKey);
        session([self::SESSION_KEY => now()->getTimestamp()]);
        SecurityLog::security('sudo_confirmed', $user);

        return true;
    }

    /** Pencereyi kapatır (rol/parola/MFA değişimi ve çıkıştan sonra). Oturum yoksa (komut) etkisizdir. */
    public static function forget(): void
    {
        if (app()->bound('session.store')) {
            session()->forget(self::SESSION_KEY);
        }
    }

    /**
     * Eylem modalına eklenecek parola alanı. Pencere açıksa boş döner: kullanıcıdan yeniden parola istenmez.
     *
     * @return list<TextInput>
     */
    public static function fields(): array
    {
        if (self::isActive()) {
            return [];
        }

        return [
            TextInput::make('sudo_password')
                ->label(__('security.sudo.password'))
                ->helperText(__('security.sudo.helper'))
                ->password()
                ->revealable()
                ->required()
                ->autocomplete('current-password'),
        ];
    }

    /**
     * Eylem gövdesinde çağrılır: pencere açıksa geçer; değilse modalda girilen parolayı doğrular.
     * Başarısızsa bildirim gösterir ve `false` döner (çağıran eylemi durdurur).
     *
     * @param  array<string, mixed>  $data  Eylem modalı verisi.
     */
    public static function verify(array $data): bool
    {
        if (self::isActive()) {
            return true;
        }

        $user = auth()->user();
        $password = $data['sudo_password'] ?? null;

        if ($user instanceof User && is_string($password) && self::confirm($user, $password)) {
            return true;
        }

        Notification::make()->danger()->title(__('security.sudo.failed'))->send();

        return false;
    }

    private static function ttlSeconds(): int
    {
        return max(1, (int) config('security.sudo_ttl_minutes')) * 60;
    }
}
