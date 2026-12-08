<?php

namespace App\Filament\Resources\Cms\Categories\Pages;

use App\Filament\Resources\Cms\Categories\PostCategoryResource;
use App\Filament\Resources\Cms\Concerns\CreatesWithSeo;
use Filament\Resources\Pages\CreateRecord;

class CreatePostCategory extends CreateRecord
{
    use CreatesWithSeo;

    protected static string $resource = PostCategoryResource::class;
}
