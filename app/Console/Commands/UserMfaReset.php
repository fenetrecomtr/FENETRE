<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Security\SecurityLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Kurtarma komutu (yalnızca sunucu erişimiyle): MFA cihazı ve kurtarma kodları kaybolan hesabın
 * çok adımlı doğrulamasını sıfırlar. Panel içi sıfırlamanın yapamadığı durum (tek Sahip) içindir.
 */
class UserMfaReset extends Command
{
    protected $signature = 'user:mfa-reset {email : MFA\'sı sıfırlanacak hesabın e-postası}';

    protected $description = 'Kurtarma: hesabın MFA kurulumunu ve kurtarma kodlarını siler, oturumlarını kapatır';

    public function handle(): int
    {
        $user = User::where('email', mb_strtolower((string) $this->argument('email')))->first();

        if ($user === null) {
            $this->error('Bu e-postayla kayıtlı hesap yok.');

            return self::FAILURE;
        }

        $user->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null])->save();

        DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();

        SecurityLog::security('mfa_reset', $user);

        $this->info('MFA sıfırlandı; hesap bir sonraki girişte yeniden kurmalıdır.');

        return self::SUCCESS;
    }
}
