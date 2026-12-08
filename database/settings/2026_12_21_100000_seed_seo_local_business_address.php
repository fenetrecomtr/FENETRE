<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * LocalBusiness JSON-LD için yapılandırılmış adres varsayılanı. Yalnızca adres henüz boşsa yazılır;
     * panelden girilmiş değer asla ezilmez.
     */
    public function up(): void
    {
        $this->migrator->update('seo.address', function (mixed $stored): array {
            // Ayar yükü JSON'dan nesne olarak gelebilir.
            $address = (array) $stored;

            if (filled($address['street'] ?? null) || filled($address['city'] ?? null)) {
                return $address;
            }

            return [
                'street' => 'Cumhuriyet, 2233. Sk. No:4/A',
                'postal_code' => '41400',
                'city' => 'Gebze',
                'region' => 'Kocaeli',
                'country' => 'TR',
            ];
        });
    }

    /** Geri alma, panelden girilmiş olabilecek adresi korumak için bilerek bir şey yapmaz. */
    public function down(): void {}
};
