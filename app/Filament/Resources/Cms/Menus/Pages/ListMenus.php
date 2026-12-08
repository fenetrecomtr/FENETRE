<?php

namespace App\Filament\Resources\Cms\Menus\Pages;

use App\Filament\Resources\Cms\Menus\MenuResource;
use Filament\Resources\Pages\ListRecords;

class ListMenus extends ListRecords
{
    protected static string $resource = MenuResource::class;
}
