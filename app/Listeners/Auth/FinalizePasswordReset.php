<?php

namespace App\Listeners\Auth;

use App\Models\User;
use App\Support\Security\LoginGuard;
use App\Support\Security\SecurityLog;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;

/**
 * Parola, bağlantıyla (davet veya sıfırlama) belirlendiğinde: hesap kilidi kalkar, eski oturumlar kapanır
 * ve olay günlüğe yazılır. Hiç girilmemiş davetli hesap için olay "davet kabul edildi" olarak kaydedilir.
 */
final class FinalizePasswordReset
{
    public function __construct(private readonly LoginGuard $guard) {}

    public function handle(PasswordReset $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        $acceptedInvitation = $user->invited_at !== null && $user->last_login_at === null;

        $this->guard->clearLock($user);

        DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
        $user->tokens()->delete();

        SecurityLog::auth($acceptedInvitation ? 'invitation_accepted' : 'password_reset_completed', $user);
    }
}
