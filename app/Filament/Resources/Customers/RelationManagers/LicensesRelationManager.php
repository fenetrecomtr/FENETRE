<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Auth\Permission;
use App\Filament\Resources\Licensing\Licenses\LicenseResource;
use App\Models\License;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/** Müşterinin "Lisanslar" sekmesi: lisansların özeti; ayrıntı ve işlemler Lisanslar ekranındadır. */
class LicensesRelationManager extends RelationManager
{
    protected static string $relationship = 'licenses';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('license_panel.customer_tab');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows(Permission::LicensesView->value);
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('key_hint')
            ->emptyStateHeading(__('license_panel.empty.licenses'))
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('plan'))
            ->columns([
                TextColumn::make('key_hint')->label(__('license_panel.fields.key_hint'))->formatStateUsing(fn (string $state): string => '•••••-'.$state)->fontFamily(FontFamily::Mono),
                TextColumn::make('plan.name')->label(__('license_panel.fields.plan')),
                TextColumn::make('status')->label(__('license_panel.fields.status'))->badge(),
                TextColumn::make('expires_at')->label(__('license_panel.fields.expires_at'))->dateTime()->placeholder(__('license_panel.never_expires')),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Action::make('createLicense')
                    ->label(__('license_panel.actions.create_license'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->authorize('create', License::class)
                    ->url(fn (): string => LicenseResource::getUrl('create', ['customer' => $this->getOwnerRecord()->getAttribute('public_id')])),
            ])
            ->recordActions([
                ViewAction::make()->label(__('license_panel.actions.go_to_license'))->url(fn (License $record): string => LicenseResource::getUrl('view', ['record' => $record])),
            ])
            ->toolbarActions([]);
    }
}
