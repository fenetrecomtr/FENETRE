<?php

namespace App\Support\Lang;

use Illuminate\Support\Collection;

/**
 * Çeviri yönetimi için kaynak dildeki her anahtarın tüm dillerdeki durumunu (dosya değeri,
 * panel düzenlemesi, geçerli değer) satır satır üretir.
 */
final class TranslationCatalog
{
    public function __construct(
        private readonly LangFiles $files,
        private readonly OverrideStore $overrides,
    ) {}

    /**
     * Her satır: id, group, key, full ile her dil için value_{kod} (geçerli değer),
     * file_{kod} (dosya değeri), overridden_{kod} ve missing_{kod}.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function rows(): Collection
    {
        $source = Locales::source();
        $rows = collect();

        foreach ($this->files->groups($source) as $group) {
            $perLocale = [];

            foreach (Locales::codes() as $locale) {
                $perLocale[$locale] = [
                    'file' => $this->files->flat($locale, $group),
                    'overrides' => $this->overrides->forGroup($locale, $group),
                ];
            }

            foreach (array_keys($perLocale[$source]['file']) as $key) {
                $row = ['id' => $group.'|'.$key, 'group' => $group, 'key' => $key, 'full' => $group.'.'.$key];

                foreach ($perLocale as $locale => $data) {
                    $file = $data['file'][$key] ?? '';
                    $override = $data['overrides'][$key] ?? null;
                    $effective = $override ?? $file;

                    $row["file_{$locale}"] = $file;
                    $row["value_{$locale}"] = $effective;
                    $row["overridden_{$locale}"] = $override !== null;
                    $row["missing_{$locale}"] = trim($effective) === '';
                }

                $rows->push($row);
            }
        }

        return $rows;
    }

    /**
     * Dil başına eksik çeviri sayısı (kaynak dil hariç).
     *
     * @return array<string, int>
     */
    public function missingCounts(): array
    {
        $rows = $this->rows();

        return collect(Locales::translated())
            ->mapWithKeys(fn (string $locale): array => [$locale => $rows->where("missing_{$locale}", true)->count()])
            ->all();
    }

    /** @return array<string, mixed>|null */
    public function find(string $group, string $key): ?array
    {
        return $this->rows()->firstWhere('id', $group.'|'.$key);
    }
}
