<?php

namespace App\Filament\Resources\Billing\TaxRates\Pages;

use App\Filament\Resources\Billing\TaxRates\TaxRateResource;
use App\Filament\Resources\Concerns\FillsTranslations;
use Filament\Resources\Pages\EditRecord;

class EditTaxRate extends EditRecord
{
    use FillsTranslations;

    protected static string $resource = TaxRateResource::class;
}
