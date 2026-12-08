<?php

namespace App\Filament\Resources\Cms\NotFound\Pages;

use App\Filament\Resources\Cms\NotFound\NotFoundHitResource;
use Filament\Resources\Pages\ListRecords;

class ListNotFoundHits extends ListRecords
{
    protected static string $resource = NotFoundHitResource::class;
}
