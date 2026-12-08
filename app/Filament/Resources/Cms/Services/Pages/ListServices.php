<?php

namespace App\Filament\Resources\Cms\Services\Pages;

use App\Filament\Resources\Cms\Pages\Pages\ListPages;
use App\Filament\Resources\Cms\Services\ServiceResource;

class ListServices extends ListPages
{
    protected static string $resource = ServiceResource::class;
}
