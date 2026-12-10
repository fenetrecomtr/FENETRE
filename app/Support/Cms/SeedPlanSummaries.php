<?php

namespace App\Support\Cms;

use App\Models\Plan;
use App\Support\Lang\Locales;

/**
 * Örnek katalog planlarının özetleri (`lang/{dil}/cms_seed_catalog.php`): yalnız bilinen kodlu planın BOŞ dil alanı
 * doldurulur; editörün yazdığı metne dokunulmaz.
 */
final class SeedPlanSummaries
{
    /** @return list<string> Eksiği olan (uygulanırsa doldurulan) plan kodları. */
    public function fill(bool $apply): array
    {
        $changed = [];

        foreach (Plan::query()->orderBy('id')->get() as $plan) {
            $missing = [];

            foreach (Locales::codes() as $locale) {
                $key = 'cms_seed_catalog.plans.'.$plan->code;

                if (trans()->has($key, $locale, false) && blank($plan->getTranslation('description', $locale, false))) {
                    $missing[$locale] = (string) trans($key, [], $locale);
                }
            }

            if ($missing === []) {
                continue;
            }

            if ($apply) {
                foreach ($missing as $locale => $text) {
                    $plan->setTranslation('description', $locale, $text);
                }

                $plan->save();
            }

            $changed[] = $plan->code;
        }

        return $changed;
    }
}
