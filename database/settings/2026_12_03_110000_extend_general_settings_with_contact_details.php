<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /** Marka, iletişim ve çalışma saatleri alanlarını ilk kurulum varsayılanlarıyla ekler. */
    public function up(): void
    {
        $previousDefaultName = config('app.name');

        $this->migrator->add('general.brand_name', 'FENETRE');
        $this->migrator->add('general.site_url', 'https://www.fenetre.com.tr/');
        $this->migrator->add('general.phone', '+905403363873');
        $this->migrator->add('general.whatsapp', '+905403363873');
        $this->migrator->add('general.address', 'Cumhuriyet, 2233. Sk. No:4/A 41400 Gebze/Kocaeli');
        $this->migrator->add('general.working_hours', [
            $this->day('monday', '08:00', '18:00'),
            $this->day('tuesday', '08:00', '18:00'),
            $this->day('wednesday', '08:00', '18:00'),
            $this->day('thursday', '08:00', '18:00'),
            $this->day('friday', '08:00', '18:00'),
            $this->day('saturday', '10:00', '18:00'),
            $this->day('sunday', '10:00', '15:00'),
        ]);

        // Henüz özelleştirilmemiş başlangıç değerleri yeni varsayılanlarla değiştirilir.
        $this->migrator->update('general.site_name', fn (string $name) => $name === $previousDefaultName ? 'FENETRE' : $name);
        $this->migrator->update('general.support_email', fn (?string $email) => $email ?? 'info@fenetre.com.tr');
    }

    /** @return array{day: string, is_open: bool, opens_at: string, closes_at: string} */
    private function day(string $day, string $opensAt, string $closesAt): array
    {
        return ['day' => $day, 'is_open' => true, 'opens_at' => $opensAt, 'closes_at' => $closesAt];
    }

    public function down(): void
    {
        foreach (['brand_name', 'site_url', 'phone', 'whatsapp', 'address', 'working_hours'] as $name) {
            $this->migrator->deleteIfExists('general.'.$name);
        }
    }
};
