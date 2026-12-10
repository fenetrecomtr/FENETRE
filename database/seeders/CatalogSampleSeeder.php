<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Plan;
use App\Support\Cms\SeedCompareRows;
use App\Support\Cms\SeedPlanSummaries;
use App\Support\Lang\Locales;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Seeder;

/**
 * YALNIZCA yerel geliştirme için örnek katalog. Plan ve modül adları genel bir
 * iskelettir; tutarlar YER TUTUCUDUR ve gerçek fiyat kararı değildir.
 */
class CatalogSampleSeeder extends Seeder
{
    /** key => [tr, en, de, fr, nl] */
    private const MODULES = [
        'production' => ['Üretim', 'Manufacturing', 'Fertigung', 'Production', 'Productie'],
        'service_field' => ['Servis ve Saha', 'Field Service', 'Außendienst', 'Service terrain', 'Buitendienst'],
        'hr' => ['İnsan Kaynakları', 'Human Resources', 'Personalwesen', 'Ressources humaines', 'HR'],
        'accounting' => ['Muhasebe', 'Accounting', 'Buchhaltung', 'Comptabilité', 'Boekhouding'],
        'automation' => ['Otomasyon', 'Automation', 'Automatisierung', 'Automatisation', 'Automatisering'],
        'project' => ['Proje', 'Projects', 'Projekte', 'Projets', 'Projecten'],
    ];

    /** code => [adlar, dahil modüller, aylık USD yer tutucu] */
    private const PLANS = [
        'starter' => [['Başlangıç', 'Starter', 'Starter', 'Démarrage', 'Starter'], [], '29'],
        'business' => [['İşletme', 'Business', 'Business', 'Entreprise', 'Business'], ['accounting', 'project'], '79'],
        'enterprise' => [['Kurumsal', 'Enterprise', 'Enterprise', 'Grands comptes', 'Enterprise'], ['accounting', 'project', 'hr', 'automation'], '199'],
    ];

    /** Yer tutucu dönüşüm çarpanları (gerçek kur değildir). */
    private const RATES = ['USD' => '1', 'EUR' => '0.9', 'TRY' => '35'];

    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $locales = Locales::codes();

        $modules = [];
        foreach (self::MODULES as $key => $names) {
            $module = Module::query()->firstOrNew(['key' => $key]);
            $module->setTranslations('name', array_combine($locales, $names));
            $module->sort_order = count($modules) + 1;
            $module->save();
            $this->prices($module->prices(), '19');
            $modules[$key] = $module;
        }

        $order = 0;
        foreach (self::PLANS as $code => [$names, $included, $usd]) {
            $plan = Plan::query()->firstOrNew(['code' => $code]);
            $plan->setTranslations('name', array_combine($locales, $names));
            $plan->sort_order = ++$order;
            $plan->is_featured = $code === 'business';
            $plan->save();
            $plan->modules()->sync(array_map(fn (string $key): int => $modules[$key]->id, $included));
            $this->prices($plan->prices(), $usd);
        }

        app(SeedPlanSummaries::class)->fill(true);
        app(SeedCompareRows::class)->fill(true);
    }

    /**
     * Aylık ve yıllık (10 aylık tutar) fiyat satırlarını üç para biriminde yazar.
     *
     * @param  HasMany<*, *>  $relation
     * @param  numeric-string  $monthlyUsd
     */
    private function prices(HasMany $relation, string $monthlyUsd): void
    {
        foreach (self::RATES as $currency => $rate) {
            $monthly = bcmul($monthlyUsd, $rate, 4);

            $relation->updateOrCreate(['currency' => $currency, 'billing_period' => 'monthly'], ['amount' => $monthly]);
            $relation->updateOrCreate(['currency' => $currency, 'billing_period' => 'yearly'], ['amount' => bcmul($monthly, '10', 4)]);
        }
    }
}
