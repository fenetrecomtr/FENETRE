<?php

namespace App\Support\Security;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\Users\AccountLocked;
use App\Notifications\Users\LoginAlert;
use App\Notifications\Users\NewDeviceLogin;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Giriş güvenliği: deneme kaydı, IP + hesap bazlı engel, süreli hesap kilidi ve uyarılar.
 *
 * Kilit modeli saldırganın hesabı tek başına dışarıda tutmasına izin vermez (bkz. `config/security.php`):
 *  - Aynı IP'nin aynı hesaba pencere içindeki hatalı denemesi `per_ip_attempts` değerine ulaşınca yalnızca
 *    o IP o hesap için engellenir (`isBlocked`); hesap ve meşru sahibi etkilenmez.
 *  - Hesap kilidi, her IP'nin katkısı `per_ip_attempts` ile sınırlanarak hesaplanan toplamdan doğar; tek bir
 *    IP bu eşiklere ulaşamaz. Kilit süreli olup dolunca kendiliğinden açılır, sayım da o andan yeniden başlar.
 *  - Hesap sahibi kilidi e-postadaki imzalı bağlantıyla veya parola sıfırlayarak açar (`clearLock`).
 * Kilitli hesap, doğru parolayla bile içeri alınmaz (`User::canAccessPanel`) ve arayüz her zaman aynı genel
 * hata iletisini verir; böylece hesabın var olup olmadığı veya kilitli olduğu dışarıdan anlaşılmaz.
 * `login_attempts` tablosunda ham e-posta tutulmaz, yalnızca anahtarlı özeti (HMAC) saklanır.
 */
final class LoginGuard
{
    /** Hatalı bir girişi işler: kayıt, sınırlı sayım, gerekirse süreli kilit ve uyarılar. */
    public function recordFailure(?User $user, string $email): void
    {
        // Kilitli veya pasif hesapta doğru parola da "başarısız" sayılır (panel girişi reddedilir), ancak kilit
        // süresi uzatılmaz: saldırgan kilitli hesabı tekrar tekrar deneyerek süreyi uzatamaz.
        $outcome = match (true) {
            $user?->isLocked() => 'locked',
            $user !== null && ! $user->is_active => 'inactive',
            default => 'bad_credentials',
        };

        $this->record($email, $user, $outcome);

        if ($user === null || $outcome !== 'bad_credentials') {
            return;
        }

        $count = $this->effectiveFailures($user);
        $user->forceFill(['failed_login_count' => $count])->saveQuietly();

        $minutes = $this->lockMinutes($count);

        if ($minutes === 0) {
            return;
        }

        $user->forceFill(['locked_until' => now()->addMinutes($minutes)])->saveQuietly();

        SecurityLog::auth('account_locked', $user, ['failed_count' => $count, 'minutes' => $minutes]);
        $this->notifyLock($user);
        $this->alertOwners($user);
    }

    /** Bu IP, bu hesaba pencere içinde izin verilen hatalı deneme sayısını doldurdu mu? */
    public function isBlocked(string $email, string $ip): bool
    {
        $user = User::query()->where('email', mb_strtolower(trim($email)))->first();

        return DB::table('login_attempts')
            ->where('email_hash', $this->hashEmail($email))
            ->where('ip', $ip)
            ->where('outcome', 'bad_credentials')
            ->where('created_at', '>=', $this->countingStart($user))
            ->count() >= $this->perIpAttempts();
    }

    /**
     * Kilidi ve sayacı sıfırlar; sayım bu andan yeniden başlar (`unlocked` kaydı sınır işaretidir).
     * Parola sıfırlama ve e-postadaki kilit açma bağlantısı bunu çağırır.
     */
    public function clearLock(User $user): void
    {
        $user->forceFill(['failed_login_count' => 0, 'locked_until' => null])->saveQuietly();

        $this->record($user->email, $user, 'unlocked');
    }

    /**
     * Başarılı kimlik doğrulamayı işler. Hesap kilitli/pasifse (panel girişi reddedilecektir) sayaç
     * sıfırlanmaz ve yeni cihaz bildirimi gönderilmez; yalnızca deneme kaydı düşülür.
     */
    public function recordSuccess(User $user): void
    {
        $outcome = match (true) {
            ! $user->is_active => 'inactive',
            $user->isLocked() => 'locked',
            default => 'success',
        };

        $newDevice = $outcome === 'success' && $this->isNewDevice($user);

        $this->record($user->email, $user, $outcome);

        if ($outcome !== 'success') {
            return;
        }

        $user->forceFill([
            'failed_login_count' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ])->saveQuietly();

        SecurityLog::auth('login', $user);

        if ($newDevice && config('security.notify_new_device')) {
            $user->notify(new NewDeviceLogin((string) request()->ip(), $this->userAgent()));
        }
    }

    /** E-postanın anahtarlı özeti: aynı e-posta aynı özeti verir, ancak özetten e-posta geri çıkarılamaz. */
    public function hashEmail(string $email): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)), (string) config('app.key'));
    }

    /** Verilen hatalı deneme sayısına karşılık gelen kilit süresi (dakika); eşik altında 0. */
    public function lockMinutes(int $failedCount): int
    {
        $minutes = 0;

        foreach ((array) config('security.lockout.steps') as $threshold => $duration) {
            if ($failedCount >= $threshold) {
                $minutes = (int) $duration;
            }
        }

        return $minutes;
    }

    private function record(string $email, ?User $user, string $outcome): void
    {
        if ($user === null && $this->unknownEmailQuotaExceeded()) {
            return;
        }

        DB::table('login_attempts')->insert([
            'email_hash' => $this->hashEmail($email),
            'user_id' => $user?->getKey(),
            'ip' => (string) request()->ip(),
            'user_agent' => $this->userAgent(),
            'outcome' => $outcome,
            'created_at' => now(),
        ]);
    }

    /** Hesap sahibine kilit bildirimi ve e-postadan kilit açma bağlantısı gider; posta hatası girişi bozmaz. */
    private function notifyLock(User $user): void
    {
        try {
            $user->notify(new AccountLocked);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Sayıma giren hatalı deneme toplamı: her IP en çok `per_ip_attempts` kadar sayılır. Böylece tek IP hesabı
     * kilitleyemez; kilit için birden çok IP'den dağıtık hatalı deneme gerekir.
     */
    private function effectiveFailures(User $user): int
    {
        $cap = $this->perIpAttempts();

        return (int) DB::table('login_attempts')
            ->where('user_id', $user->getKey())
            ->where('outcome', 'bad_credentials')
            ->where('created_at', '>=', $this->countingStart($user))
            ->select('ip')
            ->selectRaw('COUNT(*) as attempts')
            ->groupBy('ip')
            ->get()
            ->sum(fn (object $row): int => min((int) $row->attempts, $cap));
    }

    /**
     * Sayımın başladığı an: pencere başı ile son sınır işaretinin (başarılı giriş, kilit açma, biten kilit)
     * geç olanı. Kilit bitince eski denemeler yeniden kilit doğurmaz.
     */
    private function countingStart(?User $user): Carbon
    {
        $start = now()->subMinutes(max(1, (int) config('security.lockout.window_minutes')));

        if ($user === null) {
            return $start;
        }

        $marker = DB::table('login_attempts')
            ->where('user_id', $user->getKey())
            ->whereIn('outcome', ['success', 'unlocked'])
            ->max('created_at');

        // Zaman damgaları saniye çözünürlüklüdür: sınırın kendi saniyesindeki eski denemeler sayılmasın diye +1 sn.
        foreach ([$marker !== null ? Carbon::parse($marker) : null, $user->locked_until?->isPast() ? $user->locked_until : null] as $boundary) {
            if ($boundary !== null && $boundary->copy()->addSecond()->greaterThan($start)) {
                $start = $boundary->copy()->addSecond();
            }
        }

        return $start;
    }

    /** Bilinmeyen e-postalar için aynı IP'nin saatlik kayıt kotası doldu mu? */
    private function unknownEmailQuotaExceeded(): bool
    {
        return DB::table('login_attempts')
            ->whereNull('user_id')
            ->where('ip', (string) request()->ip())
            ->where('created_at', '>=', now()->subHour())
            ->count() >= (int) config('security.lockout.unknown_email_rows_per_ip_hour');
    }

    private function perIpAttempts(): int
    {
        return max(1, (int) config('security.lockout.per_ip_attempts'));
    }

    /** Hesabın daha önce başarıyla girdiği ancak bu IP/tarayıcı çiftiyle girmediği durum. */
    private function isNewDevice(User $user): bool
    {
        $successes = DB::table('login_attempts')->where('user_id', $user->getKey())->where('outcome', 'success');

        return (clone $successes)->exists()
            && ! (clone $successes)->where('ip', (string) request()->ip())->where('user_agent', $this->userAgent())->exists();
    }

    /** Sahip/Yönetici hesabına yönelik saldırıda tüm Sahip'lere günde en çok bir kez haber verir. */
    private function alertOwners(User $target): void
    {
        if (! $target->hasRole(UserRole::Owner, UserRole::Admin) || ! Cache::add('login-alert:'.$target->getKey(), true, now()->addDay())) {
            return;
        }

        User::query()
            ->where('role', UserRole::Owner->value)
            ->where('is_active', true)
            ->each(fn (User $owner) => $owner->notify(new LoginAlert($target->name)));
    }

    private function userAgent(): string
    {
        return Str::limit((string) request()->userAgent(), 255, '');
    }
}
