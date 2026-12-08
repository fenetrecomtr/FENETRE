<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Security\SecurityLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Kurtarma komutu (yalnızca sunucu erişimiyle): hesabı Sahip yapar, etkinleştirir, kilidini kaldırır ve
 * oturumlarını kapatır. Hiç etkin Sahip kalmadığında yönetime geri dönüş yoludur. MFA kurulumu ilk girişte zorunludur.
 * Olay, "yapan yok, kaynak cli" olarak güvenlik günlüğüne yazılır.
 */
class UserOwnerGrant extends Command
{
    protected $signature = 'user:owner-grant {email : Sahip yapılacak hesabın e-postası}';

    protected $description = 'Kurtarma: hesabı etkin Sahip yapar, kilidi kaldırır ve oturumlarını kapatır';

    public function handle(): int
    {
        $user = User::withTrashed()->where('email', mb_strtolower((string) $this->argument('email')))->first();

        if ($user === null) {
            $this->error('Bu e-postayla kayıtlı hesap yok.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($user): void {
            if ($user->trashed()) {
                $user->restore();
            }

            $user->forceFill([
                'role' => UserRole::Owner,
                'is_active' => true,
                'locked_until' => null,
                'failed_login_count' => 0,
                'remember_token' => Str::random(60),
            ])->save();
        });

        DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();

        SecurityLog::security('owner_granted', $user);

        $this->info('Hesap etkin Sahip yapıldı; ilk girişte MFA kurulumu istenecek.');

        return self::SUCCESS;
    }
}
