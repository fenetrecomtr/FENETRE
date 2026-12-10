<?php

namespace App\Filament\Pages\Cms;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Enums\Cms\PageKind;
use App\Filament\Resources\Cms\Pages\PageResource;
use App\Models\Cms\Page;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page as FilamentPage;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * "Ana Sayfa" menü girişi: ana sayfa sistem sayfasının düzenleme ekranına gider. Ana sayfa da diğer sayfalar gibi
 * dil sekmeli blok oluşturucuyla düzenlenir (bloklar sürükle-bırakla sıralanır, blok kayıt defterinden seçilir);
 * ayrı bir editör yoktur, böylece yayın akışı ve sürüm geçmişi tek yerde kalır.
 */
class HomePageEditor extends FilamentPage
{
    use AuthorizesByPermission;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'cms/home-page';

    protected string $view = 'filament.cms.redirecting';

    protected static function requiredPermission(): Permission
    {
        // Yönlendirilen düzenleme ekranı güncelleme izni ister; menü girişi yalnız oraya girebilene görünür.
        return Permission::CmsPagesUpdate;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.content');
    }

    public static function getNavigationLabel(): string
    {
        return __('cms_panel.home.navigation');
    }

    public function getTitle(): string
    {
        return __('cms_panel.home.navigation');
    }

    public function mount(): void
    {
        $home = Page::query()->where('key', PageKind::Home->value)->first();

        if ($home === null) {
            Notification::make()->warning()->title(__('cms_panel.home.missing'))->send();
            $this->redirect(PageResource::getUrl('index'));

            return;
        }

        $this->redirect(PageResource::getUrl('edit', ['record' => $home]));
    }
}
