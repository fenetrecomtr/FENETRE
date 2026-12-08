<?php

namespace App\Filament\Resources\Cms\Profiles\Pages;

use App\Filament\Resources\Cms\Profiles\CatalogProfileResource;
use Filament\Resources\Pages\CreateRecord;

/** Profil önce plan/modüle bağlanarak açılır; içerik düzenleme sayfasında dil dil yazılır. */
class CreateCatalogProfile extends CreateRecord
{
    protected static string $resource = CatalogProfileResource::class;
}
