<?php

namespace App\Services\Users;

use App\Enums\UserRole;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Notifications\Users\EmailChanged;
use App\Notifications\Users\MfaResetNotice;
use App\Notifications\Users\PasswordResetByAdmin;
use App\Notifications\Users\UserInvitation;
use App\Services\Support\TicketService;
use App\Support\Security\SecurityLog;
use App\Support\Security\SudoMode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Kimlik ve yetki değişikliklerinin tek yazma yolu (davet, rol, etkinlik durumu, parola/MFA sıfırlama,
 * oturum kapatma, silme). Arayüz eylemleri bu servisin ince katmanıdır.
 *
 * `role` ve `is_active` toplu atamaya kapalıdır; burada `forceFill` ile yazılır ve kurallar
 * `UserObserver` üzerinden zorlanır. İşlemler `DB::transaction` içindedir: "son Sahip" sayımı satır
 * kilidiyle yapıldığı için eşzamanlı istekler sıralanır. Parola, kullanıcıya veya yöneticiye hiç gösterilmez.
 */
class UserAdministration
{
    /** Parola belirleme bağlantısı türleri: davet uzun, "parola sıfırla" kısa ömürlüdür (`config/auth.php`). */
    private const INVITATION_BROKER = 'invitations';

    private const RESET_BROKER = 'users';

    /** Aynı hedefe iki bağlantı e-postası arasındaki en kısa süre (saniye): posta kutusu bombalamasını önler. */
    private const LINK_COOLDOWN_SECONDS = 60;

    public function __construct(private readonly UserProtection $protection, private readonly TicketService $tickets) {}

    /**
     * Oturumdaki kullanıcının atayabileceği roller (rol seçicilerin seçenekleri).
     *
     * @return list<UserRole>
     */
    public function assignableRoles(?User $actor): array
    {
        return $this->protection->assignableRoles($actor);
    }

    /**
     * Hesabı davetle açar: kullanılamaz rastgele parola, imzalı "parola belirle" bağlantısı e-postayla gider.
     *
     * @param  array{name: string, email: string, locale: string, role: UserRole|string}  $data
     */
    public function invite(array $data, ?User $actor): User
    {
        $role = $data['role'] instanceof UserRole ? $data['role'] : UserRole::from($data['role']);

        $user = DB::transaction(function () use ($data, $role, $actor): User {
            $user = new User([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'locale' => $data['locale'],
                'password' => Hash::make(Str::random(64)),
            ]);

            $user->forceFill(['role' => $role]);
            $this->protection->guardCreate($user, $actor);

            $user->forceFill([
                'is_active' => true,
                'invited_at' => now(),
                'invited_by' => $actor?->getKey(),
            ])->save();

            return $user;
        });

        $this->sendLink($user, UserInvitation::class, self::INVITATION_BROKER);
        SecurityLog::auth('invitation_sent', $user, ['role' => $role->value]);

        return $user;
    }

    /** Daveti yeniler: önceki bağlantı geçersiz olur (aynı e-posta için tek belirteç tutulur). */
    public function resendInvitation(User $target, ?User $actor): void
    {
        $this->guardManage($target, $actor);
        $this->throttleLink($target);

        $this->sendLink($target, UserInvitation::class, self::INVITATION_BROKER);
        SecurityLog::auth('invitation_sent', $target, ['renewed' => true]);
    }

    /** Parola sıfırlama bağlantısı gönderir; hedefin açık oturumları kapatılır. Parola yöneticiye görünmez. */
    public function sendPasswordReset(User $target, ?User $actor): void
    {
        $this->guardManage($target, $actor);
        $this->throttleLink($target);

        $this->sendLink($target, PasswordResetByAdmin::class, self::RESET_BROKER);
        $this->revokeSessions($target, $actor, log: false);

        SecurityLog::security('password_reset_sent', $target);
    }

    /** Adrese bağlı bekleyen parola sıfırlama ve davet belirteçlerini siler (tablo adları auth yapılandırmasından gelir). */
    public function purgeLinkTokens(string $email): void
    {
        foreach ([self::RESET_BROKER, self::INVITATION_BROKER] as $broker) {
            DB::table(config("auth.passwords.{$broker}.table"))->where('email', $email)->delete();
        }
    }

    /**
     * Hesabın e-posta adresini değiştirir (kimlik değişikliği: sudo + rütbe kuralı arayüzde uygulanır).
     * Eski adrese kapı açık kalmasın diye bekleyen tüm bağlantı belirteçleri silinir, hedefin oturumları kapanır
     * ve eski adrese bildirim gider; bekleyen davet varsa yeni adrese yeniden gönderilir.
     */
    public function changeEmail(User $target, string $email, ?User $actor): void
    {
        $this->guardManage($target, $actor);

        $email = mb_strtolower(trim($email));
        $previous = $target->email;

        if ($email === $previous) {
            return;
        }

        DB::transaction(function () use ($target, $email, $previous): void {
            $target->forceFill(['email' => $email])->save();

            $this->purgeLinkTokens($previous);
        });

        $this->revokeSessions($target, null, log: false);
        $target->tokens()->delete();

        Notification::route('mail', $previous)->notify((new EmailChanged)->locale($target->preferredLocale()));

        if ($target->isInvitationPending()) {
            $this->sendLink($target, UserInvitation::class, self::INVITATION_BROKER);
        }

        SecurityLog::security('email_changed', $target);
    }

    public function changeRole(User $target, UserRole $role): void
    {
        $previous = DB::transaction(function () use ($target, $role): UserRole {
            $current = $this->lockTarget($target);
            $previous = $current->role;

            $current->forceFill(['role' => $role])->save();
            $this->syncFrom($target, $current);

            return $previous;
        });

        $this->revokeSessions($target, null, log: false);
        SudoMode::forget();

        SecurityLog::security('role_changed', $target, ['from' => $previous->value, 'to' => $role->value]);
    }

    public function setActive(User $target, bool $active): void
    {
        DB::transaction(function () use ($target, $active): void {
            $current = $this->lockTarget($target);

            $current->forceFill(['is_active' => $active])->save();
            $this->syncFrom($target, $current);
        });

        if (! $active) {
            $this->revokeSessions($target, null, log: false);
            $target->tokens()->delete();
        }

        SecurityLog::security($active ? 'user_activated' : 'user_deactivated', $target);
    }

    /**
     * Silme yumuşaktır: hesap anında oturumunu kaybeder, günlük ve `created_by` bağlantıları korunur.
     * Hesabın üzerindeki açık destek talepleri atamasız kuyruğa döner; aksi halde ne "Atanmamış" sekmesinde
     * ne de kimsenin kuyruğunda görünürlerdi.
     */
    public function delete(User $target): void
    {
        DB::transaction(function () use ($target): void {
            $current = $this->lockTarget($target);

            Ticket::query()->open()->assignedTo($current)->get()
                ->each(fn (Ticket $ticket) => $this->tickets->assign($ticket, null));

            $current->delete();
            $this->syncFrom($target, $current);
        });

        $this->revokeSessions($target, null, log: false);
        $target->tokens()->delete();

        SecurityLog::security('user_deleted', $target);
    }

    /** Silinmiş hesabı geri yükler (silme izniyle aynı yetki). */
    public function restore(User $target): void
    {
        DB::transaction(function () use ($target): void {
            $current = $this->lockTarget($target);

            $current->restore();
            $this->syncFrom($target, $current);
        });

        SecurityLog::security('user_restored', $target);
    }

    /**
     * Çok adımlı doğrulamayı (MFA) sıfırlar: sır ve kurtarma kodları silinir, oturumlar kapanır, hesap sahibine haber gider.
     * Sahip/Yönetici bir sonraki girişte MFA kurmak zorundadır (`EnsurePrivilegedMfa`).
     */
    public function resetMfa(User $target, ?User $actor): void
    {
        DB::transaction(function () use ($target, $actor): void {
            $current = $this->lockTarget($target);

            $this->protection->guardMfaReset($current, $actor);

            $current->forceFill([
                'app_authentication_secret' => null,
                'app_authentication_recovery_codes' => null,
            ])->save();
            $this->syncFrom($target, $current);
        });

        $this->revokeSessions($target, $actor, log: false);
        SudoMode::forget();
        $target->notify(new MfaResetNotice);

        SecurityLog::security('mfa_reset', $target);
    }

    /** Hedefin tüm oturumlarını ve "beni hatırla" belirtecini geçersiz kılar. */
    public function revokeSessions(User $target, ?User $actor, bool $log = true): void
    {
        if ($log) {
            $this->guardManage($target, $actor);
        }

        DB::table(config('session.table', 'sessions'))->where('user_id', $target->getKey())->delete();
        $target->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        if ($log) {
            SecurityLog::security('sessions_revoked', $target);
        }
    }

    /** Parola belirleme bağlantısını (davet veya sıfırlama) ilgili broker ile üretir ve bildirimi gönderir. */
    private function sendLink(User $target, string $notification, string $broker): void
    {
        $token = Password::broker($broker)->createToken($target);

        $target->notify(new $notification($token));
    }

    /**
     * Hedef başına bağlantı gönderimini sınırlar (dakikada bir). Belirteç üretimi çerçevenin `throttle`
     * ayarını uygulamaz; bu sınır olmadan yetkili biri hedef posta kutusunu doldurabilirdi.
     *
     * @throws AuthorizationException
     */
    private function throttleLink(User $target): void
    {
        if (! RateLimiter::attempt('user-link:'.$target->getKey(), 1, fn (): bool => true, self::LINK_COOLDOWN_SECONDS)) {
            throw new AuthorizationException(__('users.protection.throttled'));
        }
    }

    /**
     * Hedef satırı işlem içinde kilitleyip güncel haliyle okur. Arayüzden gelen bellekteki kayıt eskimiş
     * olabilir (rol/durum başka bir istekte değişmiş); koruma kararı hep veritabanındaki satıra göre verilir
     * ve eşzamanlı iki değişiklik bu kilitte sıraya girer. `DB::transaction` içinde çağrılmalıdır.
     */
    private function lockTarget(User $target): User
    {
        return User::withTrashed()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();
    }

    /** Kilitli satırda yapılan değişikliği çağıranın elindeki modele yansıtır (eski değerler kalmasın). */
    private function syncFrom(User $target, User $current): void
    {
        $target->setRawAttributes($current->getAttributes(), true);
    }

    /** Yönetim eylemi öncesi rütbe/kendi hesabı kuralı (arayüz gizlemesi yetmez; servis de uygular). */
    private function guardManage(User $target, ?User $actor): void
    {
        // Rütbe kararı eskimiş bellek kaydına değil güncel satıra göre verilir.
        $current = User::withTrashed()->whereKey($target->getKey())->first() ?? $target;

        if ($actor !== null && ! $this->protection->mayManage($actor, $current)) {
            throw new AuthorizationException(__('users.protection.rank'));
        }
    }
}
