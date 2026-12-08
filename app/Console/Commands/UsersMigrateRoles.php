<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Rol sisteminden önce açılmış hesaplara rol atar: ilk (en küçük kimlikli) etkin hesap Sahip,
 * diğer etkin hesaplar Yönetici, pasif hesaplar Salt Okunur olur. Sahip varsa hiçbir şey yapmaz (idempotent).
 */
class UsersMigrateRoles extends Command
{
    protected $signature = 'users:migrate-roles';

    protected $description = 'Rol öncesi hesaplara rol atar: ilk etkin hesap Sahip, diğer etkinler Yönetici, pasifler Salt Okunur';

    public function handle(): int
    {
        if (User::query()->where('role', UserRole::Owner->value)->exists()) {
            $this->info('Sahip rolünde kullanıcı zaten var; değişiklik yapılmadı.');

            return self::SUCCESS;
        }

        $users = User::query()->orderBy('id')->get();
        $firstActive = $users->first(fn (User $user): bool => $user->is_active);

        if ($firstActive === null) {
            $this->warn('Etkin kullanıcı yok; Sahip atanamadı. Yönetici hesabını `db:seed --class=AdminUserSeeder` ile oluşturun.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($users, $firstActive): void {
            foreach ($users as $user) {
                $role = match (true) {
                    $user->is($firstActive) => UserRole::Owner,
                    $user->is_active => UserRole::Admin,
                    default => UserRole::Viewer,
                };

                $user->forceFill(['role' => $role])->save();

                activity('security')
                    ->performedOn($user)
                    ->withProperties(['source' => 'cli', 'role' => $role->value])
                    ->log('role_migrated');
            }
        });

        $this->info($users->count().' hesaba rol atandı.');

        return self::SUCCESS;
    }
}
