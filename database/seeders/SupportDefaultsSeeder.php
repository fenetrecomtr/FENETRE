<?php

namespace Database\Seeders;

use App\Enums\Support\AssignmentStrategy;
use App\Enums\Support\TicketPriority;
use App\Models\Support\SupportCategory;
use App\Models\Support\SupportQueue;
use App\Models\Support\SupportSlaPolicy;
use Illuminate\Database\Seeder;

/**
 * Destek alanının başlangıç verisi: varsayılan SLA politikası, "Genel" kuyruğu ve kategori iskeleti.
 * Tekrar çalıştırılabilir (mevcut kayıtlara dokunmaz). Adlar 5 dilde başlangıç değerleridir; panelden düzenlenir.
 */
class SupportDefaultsSeeder extends Seeder
{
    /** Öncelik => [ilk yanıt dk, çözüm dk]. */
    private const DEFAULT_TARGETS = [
        'low' => [480, 4320],
        'normal' => [240, 2880],
        'high' => [120, 1440],
        'urgent' => [60, 480],
    ];

    public function run(): void
    {
        $policy = SupportSlaPolicy::query()->where('is_default', true)->first();

        if ($policy === null) {
            $policy = SupportSlaPolicy::query()->create(['name' => __('support.default_sla_policy_name', [], (string) config('locales.source')), 'use_business_hours' => true, 'warning_percent' => 80]);
            $policy->forceFill(['is_default' => true])->save();

            foreach (self::DEFAULT_TARGETS as $priority => [$firstResponse, $resolution]) {
                $policy->targets()->create(['priority' => TicketPriority::from($priority)->value, 'first_response_minutes' => $firstResponse, 'resolution_minutes' => $resolution]);
            }
        }

        if (! SupportQueue::query()->where('is_default', true)->exists()) {
            $queue = SupportQueue::query()->create([
                'name' => ['tr' => 'Genel', 'en' => 'General', 'de' => 'Allgemein', 'fr' => 'Général', 'nl' => 'Algemeen'],
                'slug' => 'general',
                'assignment_strategy' => AssignmentStrategy::Manual,
                'sla_policy_id' => $policy->getKey(),
            ]);
            $queue->forceFill(['is_default' => true])->save();
        }

        foreach ($this->categories() as $slug => $name) {
            SupportCategory::query()->firstOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);
        }
    }

    /** @return array<string, array<string, string>> */
    private function categories(): array
    {
        return [
            'licensing' => ['tr' => 'Lisans', 'en' => 'Licensing', 'de' => 'Lizenzierung', 'fr' => 'Licences', 'nl' => 'Licenties'],
            'installation' => ['tr' => 'Kurulum', 'en' => 'Installation', 'de' => 'Installation', 'fr' => 'Installation', 'nl' => 'Installatie'],
            'billing' => ['tr' => 'Faturalama', 'en' => 'Billing', 'de' => 'Abrechnung', 'fr' => 'Facturation', 'nl' => 'Facturering'],
            'technical' => ['tr' => 'Teknik Sorun', 'en' => 'Technical Issue', 'de' => 'Technisches Problem', 'fr' => 'Problème technique', 'nl' => 'Technisch probleem'],
            'general' => ['tr' => 'Genel Soru', 'en' => 'General Question', 'de' => 'Allgemeine Frage', 'fr' => 'Question générale', 'nl' => 'Algemene vraag'],
        ];
    }
}
