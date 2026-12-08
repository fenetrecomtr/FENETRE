<?php

namespace App\Filament\Resources\Cms\Authors\Pages;

use App\Filament\Resources\Cms\Authors\AuthorResource;
use App\Filament\Resources\Cms\Concerns\CreatesWithSeo;
use Filament\Resources\Pages\CreateRecord;

class CreateAuthor extends CreateRecord
{
    use CreatesWithSeo;

    protected static string $resource = AuthorResource::class;
}
