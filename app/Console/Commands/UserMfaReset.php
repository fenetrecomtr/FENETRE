<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\Users\MfaResetNotice;
use App\Services\Users\UserAdministration;
use App\Support\Security\SecurityLog;
use Illuminate\Console\Command;

/**
 * Kurtarma komutu (yalnızca sunucu erişimiyle): MFA cihazı ve kurtarma kodları kaybolan hesabın
 * çok adımlı doğrulamasını sıfırlar. Panel içi sıfırlamanın yapamadığı durum (tek Sahip) içindir.
 */
class UserMfaReset extends Command
{
    protected $signature = 'user:mfa-reset {email : MFA\'sı sıfırlanacak hesabın e-postası}';

    protected $description = 'Kurtarma: hesabın MFA kurulumunu ve kurtarma kodlarını siler, oturumlarını kapatır';

    public function handle(UserAdministration $administration): int
    {
        $user = User::where('email', mb_strtolower((string) $this->argument('email')))->first();

        if ($user === null) {
            $this->error(__('console.account_missing'));

            return self::FAILURE;
        }

        $user->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null])->save();

        // Oturumlar silinir ve "beni hatırla" belirteci yenilenir; hesap sahibine haber gider.
        $administration->revokeSessions($user, null, log: false);
        $user->notify(new MfaResetNotice);

        SecurityLog::security('mfa_reset', $user);

        $this->info(__('console.mfa_reset'));

        return self::SUCCESS;
    }
}
