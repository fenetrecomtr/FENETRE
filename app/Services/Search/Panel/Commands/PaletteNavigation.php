<?php

namespace App\Services\Search\Panel\Commands;

use App\Filament\Pages\TranslationManager;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Komut paletinin GEZİNME ve AYARLAR listeleri; panelin kayıtlı kaynak ve sayfalarından türetilir. Menüyle aynı
 * kural uygulanır: kullanıcı erişemediği ya da menüde görünmeyen sayfa listelenmez (elle gizleme yoktur).
 * Listeler istek başına bir kez hesaplanır, veritabanına gitmez.
 */
final class PaletteNavigation
{
    /** Ayar sayfası sayılan sınıf adı ön eki (`Manage...Settings`) ve ek ayar sayfaları. */
    private const SETTINGS_PREFIX = 'Manage';

    private const EXTRA_SETTINGS_PAGES = [TranslationManager::class];

    /** @var array{navigation: list<PaletteEntry>, settings: list<PaletteEntry>}|null */
    private ?array $cache = null;

    /** @return list<PaletteEntry> Ayar olmayan gezinme girişleri. */
    public function pages(): array
    {
        return $this->build()['navigation'];
    }

    /** @return list<PaletteEntry> Ayar sayfaları. */
    public function settings(): array
    {
        return $this->build()['settings'];
    }

    /** @return array{navigation: list<PaletteEntry>, settings: list<PaletteEntry>} */
    private function build(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $panel = Filament::getDefaultPanel();
        Filament::setCurrentPanel($panel);

        $navigation = [];
        $settings = [];

        foreach ($panel->getResources() as $resource) {
            if (is_subclass_of($resource, Resource::class) && $resource::shouldRegisterNavigation() && $resource::canViewAny() && array_key_exists('index', $resource::getPages())) {
                $navigation[] = $this->entry('resource-'.Str::kebab(class_basename($resource)), $resource, $resource::getUrl('index'));
            }
        }

        foreach ($panel->getPages() as $page) {
            $isExtra = in_array($page, self::EXTRA_SETTINGS_PAGES, true);

            if (! is_subclass_of($page, Page::class) || ! $page::canAccess() || (! $page::shouldRegisterNavigation() && ! $isExtra)) {
                continue;
            }

            $entry = $this->entry('page-'.Str::kebab(class_basename($page)), $page, $page::getUrl());

            if (str_starts_with(class_basename($page), self::SETTINGS_PREFIX) || $isExtra) {
                $settings[] = $entry;
            } else {
                $navigation[] = $entry;
            }
        }

        return $this->cache = ['navigation' => $navigation, 'settings' => $settings];
    }

    /** @param  class-string<resource|Page>  $class */
    private function entry(string $id, string $class, string $url): PaletteEntry
    {
        $group = $class::getNavigationGroup();
        $icon = $class::getNavigationIcon();

        return new PaletteEntry(
            id: $id,
            label: $this->text($class::getNavigationLabel()),
            icon: $icon instanceof Heroicon ? $icon : Heroicon::OutlinedArrowRight,
            url: $url,
            group: $group === null ? null : ($group instanceof UnitEnum ? $group->name : $this->text($group)),
        );
    }

    private function text(string|Htmlable $value): string
    {
        return $value instanceof Htmlable ? trim(strip_tags($value->toHtml())) : $value;
    }
}
