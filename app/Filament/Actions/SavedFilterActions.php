<?php

namespace App\Filament\Actions;

use App\Models\SavedFilter;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Liste sayfaları için "Kayıtlı Filtreler" menüsü: geçerli filtre setini adla kaydetme, uygulama ve silme.
 * Kayıtlar yalnızca sahibine görünür (`SavedFilter::ownedBy`); `$scope` listeyi ayırt eder.
 *
 * Kullanan liste sayfaları (kapsam anahtarı: sayfa): müşteriler (`customers`: ListCustomers), lisanslar, lisans
 * etkinleştirmeleri, lisans denetim günlüğü, modül talepleri ve faturalama listeleri (`billing.*`: siparişler,
 * faturalar, abonelikler, ödemeler). Yeni bir liste ekleyen kişi bu listeyi günceller; kayıtlı filtre
 * davranışı (kaydet/uygula/sil, yalnız sahibine görünür) tüm listelerde tek yerden gelir.
 */
final class SavedFilterActions
{
    public static function make(string $scope): ActionGroup
    {
        return ActionGroup::make([
            Action::make('saveFilter')
                ->label(__('filters.save'))
                ->modalSubmitActionLabel(__('filters.save_submit'))
                ->icon(Heroicon::OutlinedBookmark)
                ->schema([
                    TextInput::make('name')->label(__('filters.name'))->required()->maxLength(100),
                ])
                ->action(function (array $data, ListRecords $livewire) use ($scope): void {
                    try {
                        SavedFilter::store(auth()->id(), $scope, $data['name'], $livewire->tableFilters ?? []);
                    } catch (ValidationException $exception) {
                        Notification::make()->title(collect($exception->errors())->flatten()->first())->danger()->send();

                        return;
                    }

                    Notification::make()->title(__('filters.saved'))->success()->send();
                }),
            Action::make('applySavedFilter')
                ->label(__('filters.apply'))
                ->modalSubmitActionLabel(__('filters.apply_submit'))
                ->icon(Heroicon::OutlinedFunnel)
                ->visible(fn (): bool => self::owned($scope)->exists())
                ->schema([
                    Select::make('filter')->label(__('filters.saved_filter'))->options(fn (): array => self::options($scope))->required(),
                ])
                ->action(function (array $data, ListRecords $livewire) use ($scope): void {
                    $saved = self::owned($scope)->where('public_id', $data['filter'])->firstOrFail();

                    $livewire->tableFilters = $saved->filters;
                    $livewire->getTableFiltersForm()->fill($saved->filters);
                    $livewire->updatedTableFilters();
                }),
            Action::make('deleteSavedFilter')
                ->label(__('filters.delete'))
                ->modalSubmitActionLabel(__('filters.delete_submit'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => self::owned($scope)->exists())
                ->requiresConfirmation()
                ->schema([
                    Select::make('filter')->label(__('filters.saved_filter'))->options(fn (): array => self::options($scope))->required(),
                ])
                ->action(function (array $data) use ($scope): void {
                    self::owned($scope)->where('public_id', $data['filter'])->delete();

                    Notification::make()->title(__('filters.deleted'))->success()->send();
                }),
        ])
            ->label(__('filters.saved_filters'))
            ->icon(Heroicon::OutlinedBookmarkSquare)
            ->button()
            ->color('gray');
    }

    /** @return Builder<SavedFilter> */
    private static function owned(string $scope): Builder
    {
        return SavedFilter::ownedBy(auth()->id(), $scope);
    }

    /** @return array<string, string> */
    private static function options(string $scope): array
    {
        return self::owned($scope)->orderBy('name')->pluck('name', 'public_id')->all();
    }
}
