<?php

namespace Database\Factories;

use App\Enums\Licensing\SigningKeyStatus;
use App\Models\LicenseSigningKey;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Yalnızca KAYIT üretir: genel anahtar metni ve parmak izi yer tutucudur; gerçek imza için anahtar çifti
 * `SigningKeyManager::generate()` ile oluşturulur (özel anahtar dosyası gerekir).
 *
 * @extends Factory<LicenseSigningKey>
 */
class LicenseSigningKeyFactory extends Factory
{
    protected $model = LicenseSigningKey::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kid' => fake()->unique()->bothify('????-########'),
            'algorithm' => 'rsa-sha256',
            'public_key_pem' => "-----BEGIN PUBLIC KEY-----\nplaceholder\n-----END PUBLIC KEY-----",
            'fingerprint' => hash('sha256', fake()->unique()->uuid()),
            'status' => SigningKeyStatus::Next,
        ];
    }

    public function active(): static
    {
        return $this->state(['status' => SigningKeyStatus::Active, 'activated_at' => now()]);
    }
}
