<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'locale' => config('locales.default'),
            'is_active' => true,
            'role' => UserRole::Viewer,
            'remember_token' => Str::random(10),
        ];
    }

    /** Sahip: tüm izinler. */
    public function owner(): static
    {
        return $this->state(['role' => UserRole::Owner]);
    }

    /** Yönetici: Sahip'e ayrılmış işlemler dışında tüm izinler. */
    public function admin(): static
    {
        return $this->state(['role' => UserRole::Admin]);
    }

    /** İçerik Editörü: SEO, GEO dosyaları ve çeviri yönetimi; katalog ve müşteriler salt okunur. */
    public function editor(): static
    {
        return $this->state(['role' => UserRole::Editor]);
    }

    /** Destek: müşteri işleri; lisans/ayar yok. */
    public function support(): static
    {
        return $this->state(['role' => UserRole::Support]);
    }

    /** Salt Okunur: kontrol paneli ve iş kaynaklarını yalnızca görür. */
    public function viewer(): static
    {
        return $this->state(['role' => UserRole::Viewer]);
    }

    /** Pasif hesap: rolü ne olursa olsun hiçbir izni yoktur. */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
