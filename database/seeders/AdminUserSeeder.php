<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * İlk hesabı (Sahip) ortam değişkenlerinden oluşturur (idempotent: var olan hesabın
 * şifresi ve durumu yeniden çalıştırmada değiştirilmez).
 * Şifre koda yazılmaz; .env içindeki ADMIN_PASSWORD hash'lenerek saklanır.
 *
 * Kurtarma yolu: sistemde hiç etkin Sahip kalmamışsa ADMIN_EMAIL hesabının rolü Sahip yapılır
 * (parolası ve etkinlik durumu değişmez).
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('provisioning.admin.email');
        $password = config('provisioning.admin.password');

        if (blank($email) || blank($password)) {
            throw new RuntimeException('ADMIN_EMAIL ve ADMIN_PASSWORD ortam değişkenleri tanımlı olmalıdır.');
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => config('provisioning.admin.name'),
                'password' => Hash::make($password),
                'locale' => config('locales.default'),
            ],
        );

        // `role` toplu atamaya kapalıdır: yalnızca yeni hesapta veya etkin Sahip yokken yazılır.
        if ($user->wasRecentlyCreated || ! $this->hasActiveOwner()) {
            $user->forceFill(['role' => UserRole::Owner])->save();
        }

        // Parola ortamdan geldiği için "belirlenmiş" sayılır (davet bekleyen hesap değildir).
        if ($user->wasRecentlyCreated) {
            $user->forceFill(['password_changed_at' => now()])->save();
        }
    }

    private function hasActiveOwner(): bool
    {
        return User::query()->where('role', UserRole::Owner->value)->where('is_active', true)->exists();
    }
}
