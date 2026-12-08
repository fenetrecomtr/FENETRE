<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Schemas\CustomerForm;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\CreateRecord\Concerns\HasWizard;
use Filament\Schemas\Components\Wizard\Step;

/** Müşteri oluşturma sihirbazı: kimlik, iletişim, adres. */
class CreateCustomer extends CreateRecord
{
    use HasWizard;

    protected static string $resource = CustomerResource::class;

    /** @return array<int, Step> */
    protected function getSteps(): array
    {
        return [
            Step::make(__('customers.steps.identity'))->schema(CustomerForm::identityFields())->columns(2),
            Step::make(__('customers.steps.contact'))->schema(CustomerForm::contactFields())->columns(2),
            Step::make(__('customers.steps.address'))->schema(CustomerForm::addressFields())->columns(2),
        ];
    }
}
