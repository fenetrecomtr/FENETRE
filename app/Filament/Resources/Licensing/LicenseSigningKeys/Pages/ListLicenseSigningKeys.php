<?php

namespace App\Filament\Resources\Licensing\LicenseSigningKeys\Pages;

use App\Filament\Actions\Licensing\SigningKeyActions;
use App\Filament\Resources\Licensing\LicenseSigningKeys\LicenseSigningKeyResource;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;

class ListLicenseSigningKeys extends ListRecords
{
    protected static string $resource = LicenseSigningKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SigningKeyActions::healthCheck(),
            // Yeni anahtar üretimi özel anahtarı sunucuda yazar; panel yalnızca komutu gösterir.
            Action::make('howToGenerate')
                ->label(__('license_panel.actions.how_to_generate.label'))
                ->icon(Heroicon::OutlinedCommandLine)
                ->color('gray')
                ->modalHeading(__('license_panel.actions.how_to_generate.heading'))
                ->modalDescription(__('license_panel.actions.how_to_generate.description'))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('license_panel.actions.close'))
                ->schema([
                    TextEntry::make('command')
                        ->hiddenLabel()
                        ->state('php artisan licensing:keys:rotate --min-client-version=X.Y.Z')
                        ->fontFamily(FontFamily::Mono)
                        ->copyable(),
                ]),
        ];
    }
}
