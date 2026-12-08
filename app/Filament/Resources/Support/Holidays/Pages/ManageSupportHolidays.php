<?php

namespace App\Filament\Resources\Support\Holidays\Pages;

use App\Filament\Resources\Support\Holidays\SupportHolidayResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSupportHolidays extends ManageRecords
{
    protected static string $resource = SupportHolidayResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
