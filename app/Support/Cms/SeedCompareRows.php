<?php

namespace App\Support\Cms;

use App\Models\Cms\FeatureGroup;
use App\Models\Cms\FeatureRow;
use App\Models\Module;
use App\Models\Plan;
use Illuminate\Support\Facades\DB;

/**
 * Plan karşılaştırma tablosunun başlangıç satırları: etkin her modül için, değeri katalogdaki plan-modül ilişkisinden
 * türeyen bir satır. Metin uydurulmaz (satır adı modülün adıdır). Yalnız HİÇ satır yokken yazılır; editörün satırlarına
 * dokunulmaz.
 */
final class SeedCompareRows
{
    /** @return list<string> Eklenen (ya da kuru çalıştırmada eklenecek) satırların modül anahtarları. */
    public function fill(bool $apply): array
    {
        if (FeatureRow::query()->exists()) {
            return [];
        }

        $modules = Module::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();

        // Hiçbir etkin plan modül içermiyorsa tablo yalnız "dahil değil" yazardı: satır eklenmez.
        if (! Plan::query()->where('is_active', true)->whereHas('modules', fn ($query) => $query->where('is_active', true))->exists()) {
            return [];
        }

        if ($apply) {
            DB::transaction(function () use ($modules): void {
                $group = FeatureGroup::query()->create(['name' => $this->groupName(), 'sort_order' => 1, 'is_active' => true]);

                foreach ($modules->values() as $index => $module) {
                    FeatureRow::query()->create([
                        'group_id' => $group->getKey(),
                        'module_id' => $module->getKey(),
                        'label' => $module->getTranslations('name'),
                        'sort_order' => $index + 1,
                        'is_active' => true,
                    ]);
                }
            });
        }

        return array_values($modules->pluck('key')->map(fn (mixed $key): string => (string) $key)->all());
    }

    /** @return array<string, string> Dil => grup adı. */
    private function groupName(): array
    {
        $names = [];

        foreach (array_keys((array) config('locales.supported')) as $locale) {
            $names[(string) $locale] = (string) trans('cms_seed_catalog.matrix.group', [], (string) $locale);
        }

        return $names;
    }
}
