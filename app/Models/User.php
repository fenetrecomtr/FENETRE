<?php

namespace App\Models;

use App\Auth\Permission;
use App\Auth\RolePermissions;
use App\Enums\UserRole;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Observers\UserObserver;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property UserRole $role
 * @property bool $is_active
 * @property string $public_id
 * @property Carbon|null $invited_at
 * @property Carbon|null $password_changed_at
 * @property Carbon|null $last_login_at
 * @property Carbon|null $last_active_at
 * @property Carbon|null $locked_until
 * @property int $failed_login_count
 * @property array<int, string>|null $app_authentication_recovery_codes
 */
// `role`, `is_active` ve kilit alanları bilerek doldurulabilir değildir: yalnızca `UserAdministration`,
// `LoginGuard` ve kurulum komutları yazar.
#[Fillable(['name', 'email', 'password', 'locale'])]
#[ObservedBy(UserObserver::class)]
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasPublicId, LogsModelActivity, Notifiable, SoftDeletes;

    protected static string $activityLogName = 'users';

    /** @var list<string> Günlüğe giren alanlar; parola ve MFA değerleri HİÇBİR koşulda girmez. */
    protected static array $activityLogAttributes = ['name', 'email', 'role', 'is_active', 'locale', 'locked_until'];

    /** Yeni hesap en kısıtlı rolle başlar (veritabanı varsayılanıyla aynı). */
    protected $attributes = ['role' => 'viewer'];

    /**
     * Etkin, silinmemiş ve kilitli olmayan kullanıcılar yönetim paneline girebilir; sayfa ve eylem yetkisi rolden gelir.
     * Filament bunu her istekte sorar; pasife alma ve kilit açık oturumda da bir sonraki istekte etkili olur.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && ! $this->trashed() && ! $this->isLocked();
    }

    /** Bildirim ve e-postalar kullanıcının arayüz dilinde gider. */
    public function preferredLocale(): string
    {
        return $this->locale;
    }

    /** Hesap, hatalı girişler nedeniyle geçici olarak kilitli mi? */
    public function isLocked(): bool
    {
        return $this->locked_until?->isFuture() ?? false;
    }

    /** Uygulama tabanlı çok adımlı doğrulama (MFA) etkin mi? */
    public function hasMfaEnabled(): bool
    {
        return filled($this->app_authentication_secret);
    }

    /** Davet edildi ama parolasını henüz belirlemedi mi? */
    public function isInvitationPending(): bool
    {
        return $this->invited_at !== null && $this->password_changed_at === null;
    }

    /** @return BelongsTo<User, $this> */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(self::class, 'invited_by');
    }

    protected static function booted(): void
    {
        // Parola her değiştiğinde (profil, sıfırlama bağlantısı, komut) zaman damgası güncellenir.
        // Oluşturma sırasında değil: davetle açılan hesabın rastgele parolası "belirlenmiş" sayılmaz.
        static::saving(function (self $user): void {
            if ($user->exists && $user->isDirty('password')) {
                $user->password_changed_at = now();
            }
        });
    }

    /** Etkin kullanıcının rolü bu izni veriyor mu? Pasif hesap hiçbir izne sahip değildir. */
    public function hasPermission(Permission $permission): bool
    {
        return $this->is_active && RolePermissions::allows($this->role, $permission);
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'invited_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'last_active_at' => 'datetime',
            'locked_until' => 'datetime',
            'role' => UserRole::class,
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(?string $secret): void
    {
        $this->app_authentication_secret = $secret;
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    /** @return array<int, string>|null */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    /** @param  array<int, string>|null  $codes */
    public function saveAppAuthenticationRecoveryCodes(?array $codes): void
    {
        $this->app_authentication_recovery_codes = $codes;
        $this->save();
    }
}
