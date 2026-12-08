<?php

namespace App\Services\Search\Panel;

use App\Models\User;
use App\Services\Search\Panel\Commands\PaletteCommandRegistry;
use App\Services\Search\Panel\Commands\PaletteEntry;
use App\Services\Search\Panel\Commands\PaletteNavigation;

/**
 * Paletin statik bölümlerini (eylemler, gezinme, ayarlar) sorguya göre süzer. Bellekte çalışır, veritabanına gitmez.
 * Eşleşme katlanmış metinde ("ayarlar" = "AYARLAR" = "ayarlar") alt dize aramasıdır; başlıkla başlayanlar önde gelir.
 */
class PaletteCatalog
{
    /** Boş sorguda önerilen eylem sayısı. */
    private const SUGGESTED_ACTIONS = 5;

    /** Bir bölümde gösterilen en çok giriş. */
    private const SECTION_LIMIT = 8;

    public function __construct(
        private readonly PaletteCommandRegistry $commands,
        private readonly PaletteNavigation $navigation,
    ) {}

    /**
     * @return array{actions: list<PaletteEntry>, navigation: list<PaletteEntry>, settings: list<PaletteEntry>}
     */
    public function sections(User $user, SearchQuery $query): array
    {
        $term = $query->folded;

        return [
            'actions' => $query->showsSection('actions') ? $this->filter($this->commands->for($user), $term, $term === '' ? self::SUGGESTED_ACTIONS : self::SECTION_LIMIT) : [],
            'navigation' => $query->showsSection('navigation') && $term !== '' ? $this->filter($this->navigation->pages(), $term, self::SECTION_LIMIT) : [],
            'settings' => $query->showsSection('settings') && $term !== '' ? $this->filter($this->navigation->settings(), $term, self::SECTION_LIMIT) : [],
        ];
    }

    /**
     * @param  list<PaletteEntry>  $entries
     * @return list<PaletteEntry>
     */
    private function filter(array $entries, string $term, int $limit): array
    {
        if ($term !== '') {
            $entries = array_values(array_filter($entries, fn (PaletteEntry $entry): bool => str_contains($entry->haystack, $term)));
            usort($entries, fn (PaletteEntry $a, PaletteEntry $b): int => (int) str_starts_with($b->haystack, $term) <=> (int) str_starts_with($a->haystack, $term));
        }

        return array_slice($entries, 0, $limit);
    }
}
