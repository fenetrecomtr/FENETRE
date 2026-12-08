<?php

namespace App\Support\DesignSystem\Catalog;

use App\Support\DesignSystem\ComponentContract;
use App\Support\DesignSystem\ComponentManifest;

/**
 * Bileşen aileleri: alt parçalar (`table.cell`, `command-item`) tek bir aile başlığı altında anlatılır. Aile anahtarı
 * `lang/<dil>/ds_catalog.php` içindeki `families` bölümünün anahtarıdır.
 */
final class ComponentFamilies
{
    /** Adından aile çıkmayan parçalar: bileşen => aile. */
    private const MEMBERS = [
        'command-group' => 'command-palette', 'command-item' => 'command-palette',
        'dropdown-item' => 'dropdown-menu', 'dropdown-label' => 'dropdown-menu', 'dropdown-separator' => 'dropdown-menu',
        'floating.trigger' => 'popover', 'nav-item' => 'nav', 'nav.icon' => 'nav', 'nav.link' => 'nav',
    ];

    public function __construct(private readonly ComponentManifest $manifest) {}

    /** Bileşenin aile anahtarı (`x-ui.table.cell` => `table`). */
    public static function of(string $component): string
    {
        $short = substr($component, strlen('x-ui.'));

        if (str_starts_with($short, 'section.')) {
            return $short;
        }

        return self::MEMBERS[$short] ?? explode('.', $short)[0];
    }

    /** @return array<string, list<ComponentContract>> Aile => üyeler (kök bileşen önce). */
    public function all(): array
    {
        $families = [];

        foreach ($this->manifest->all() as $contract) {
            $families[self::of($contract->name)][] = $contract;
        }

        foreach ($families as $family => &$members) {
            usort($members, fn (ComponentContract $a, ComponentContract $b): int => [$a->name !== 'x-ui.'.$family, $a->name] <=> [$b->name !== 'x-ui.'.$family, $b->name]);
        }

        ksort($families);

        return $families;
    }

    /** @return list<ComponentContract> Ailenin üyeleri; aile yoksa boş. */
    public function members(string $family): array
    {
        return $this->all()[$family] ?? [];
    }

    /** Aile anahtarının dil dosyasındaki karşılığı. */
    public static function langKey(string $family): string
    {
        return str_replace('.', '_', $family);
    }

    /** Aile adresi (`section.hero-product` => `section-hero-product`). */
    public static function slug(string $family): string
    {
        return str_replace('.', '-', $family);
    }

    public function fromSlug(string $slug): ?string
    {
        foreach (array_keys($this->all()) as $family) {
            if (self::slug($family) === $slug) {
                return $family;
            }
        }

        return null;
    }
}
