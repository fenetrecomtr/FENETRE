<?php

namespace App\Filament\Resources\Licensing\Licenses\Pages;

use App\Filament\Actions\Licensing\LicenseActions;
use App\Filament\Resources\Licensing\Licenses\LicenseResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewLicense extends ViewRecord
{
    protected static string $resource = LicenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LicenseActions::reveal(),
            EditAction::make(),
            ActionGroup::make([
                LicenseActions::suspend(),
                LicenseActions::reactivate(),
                LicenseActions::extend(),
                LicenseActions::rotateKey(),
                LicenseActions::revoke(),
            ])->label(__('license_panel.actions.more'))->icon(Heroicon::OutlinedEllipsisVertical)->button()->color('gray'),
        ];
    }
}
