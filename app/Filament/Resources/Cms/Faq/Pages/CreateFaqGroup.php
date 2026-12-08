<?php

namespace App\Filament\Resources\Cms\Faq\Pages;

use App\Filament\Resources\Cms\Faq\FaqGroupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFaqGroup extends CreateRecord
{
    protected static string $resource = FaqGroupResource::class;
}
