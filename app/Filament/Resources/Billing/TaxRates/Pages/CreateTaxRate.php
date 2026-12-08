<?php

namespace App\Filament\Resources\Billing\TaxRates\Pages;

use App\Filament\Resources\Billing\TaxRates\TaxRateResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTaxRate extends CreateRecord
{
    protected static string $resource = TaxRateResource::class;
}
