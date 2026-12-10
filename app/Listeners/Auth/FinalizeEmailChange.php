<?php

namespace App\Listeners\Auth;

use App\Models\User;
use App\Notifications\Users\EmailChanged;
use App\Services\Users\UserAdministration;
use App\Support\Security\ActiveSessions;
use App\Support\Security\SecurityLog;
use App\Support\Security\SudoMode;
use Filament\Auth\Events\EmailChangeVerified;
use Illuminate\Support\Facades\Notification;

/**
 * Yeni e-posta adresi, adresteki bağlantıyla doğrulanıp değiştiğinde: eski adrese bağlı bekleyen parola/davet
 * belirteçleri silinir, diğer oturumlar kapanır, sudo penceresi sıfırlanır, olay günlüğe yazılır ve eski adrese
 * haber gider. Adres, doğrulanana kadar değişmez (panelde `emailChangeVerification`).
 */
final class FinalizeEmailChange
{
    public function __construct(private readonly UserAdministration $users) {}

    public function handle(EmailChangeVerified $event): void
    {
        $user = $event->getUser();

        if (! $user instanceof User) {
            return;
        }

        $previous = $event->getPreviousEmail();

        SudoMode::forget();
        ActiveSessions::revokeOthers($user, session()->getId());
        SecurityLog::security('email_changed', $user);

        $this->users->purgeLinkTokens($previous);

        Notification::route('mail', $previous)->notify((new EmailChanged)->locale($user->preferredLocale()));
    }
}
