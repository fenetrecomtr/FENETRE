<?php

namespace App\Filament\Resources\Comms\Concerns;

use App\Models\SavedFilter;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Liste sayfalarına "kayıtlı filtreler" eylem grubu ekler (kaydet / uygula / sil). Kayıtlar yalnız sahibine görünür
 * (`SavedFilter::ownedBy`); sayfa yalnızca hangi liste için olduğunu (`savedFilterScope()`) bildirir.
 */
trait HasSavedFilters
{
    /** Kayıtlı filtrelerin ait olduğu liste anahtarı. */
    abstract protected function savedFilterScope(): string;

    /** `hasSavedFilters()` sonucunun istek içi önbelleği; null = henüz hesaplanmadı. */
    private ?bool $hasSavedFiltersMemo = null;

    protected function savedFiltersActions(): ActionGroup
    {
        return ActionGroup::make([
            Action::make('saveFilter')
                ->label(__('filters.save'))
                ->modalSubmitActionLabel(__('filters.save_submit'))
                ->icon(Heroicon::OutlinedBookmark)
                ->schema([
                    TextInput::make('name')->label(__('filters.name'))->required()->maxLength(100),
                ])
                ->action(function (array $data): void {
                    try {
                        SavedFilter::store(auth()->id(), $this->savedFilterScope(), $data['name'], $this->tableFilters ?? []);
                    } catch (ValidationException $exception) {
                        Notification::make()->title(collect($exception->errors())->flatten()->first())->danger()->send();

                        return;
                    }

                    $this->hasSavedFiltersMemo = null;

                    Notification::make()->title(__('filters.saved'))->success()->send();
                }),
            Action::make('applySavedFilter')
                ->label(__('filters.apply'))
                ->modalSubmitActionLabel(__('filters.apply_submit'))
                ->icon(Heroicon::OutlinedFunnel)
                ->visible(fn (): bool => $this->hasSavedFilters())
                ->schema([
                    Select::make('filter')->label(__('filters.saved_filter'))->options(fn (): array => $this->savedFilterOptions())->required(),
                ])
                ->action(function (array $data): void {
                    $saved = $this->ownSavedFilters()->where('public_id', $data['filter'])->firstOrFail();

                    $this->tableFilters = $saved->filters;
                    $this->getTableFiltersForm()->fill($saved->filters);
                    $this->handleTableFilterUpdates();
                }),
            Action::make('deleteSavedFilter')
                ->label(__('filters.delete'))
                ->modalSubmitActionLabel(__('filters.delete_submit'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => $this->hasSavedFilters())
                ->requiresConfirmation()
                ->schema([
                    Select::make('filter')->label(__('filters.saved_filter'))->options(fn (): array => $this->savedFilterOptions())->required(),
                ])
                ->action(function (array $data): void {
                    $this->ownSavedFilters()->where('public_id', $data['filter'])->delete();
                    $this->hasSavedFiltersMemo = null;

                    Notification::make()->title(__('filters.deleted'))->success()->send();
                }),
        ])
            ->label(__('filters.saved_filters'))
            ->icon(Heroicon::OutlinedBookmarkSquare)
            ->button()
            ->color('gray');
    }

    /** Kullanıcının bu liste için kayıtlı filtresi var mı; çizim başına bir kez sorgulanır, kaydet/sil sonrası sıfırlanır. */
    private function hasSavedFilters(): bool
    {
        return $this->hasSavedFiltersMemo ??= $this->ownSavedFilters()->exists();
    }

    /** @return Builder<SavedFilter> */
    private function ownSavedFilters(): Builder
    {
        return SavedFilter::ownedBy(auth()->id(), $this->savedFilterScope());
    }

    /** @return array<string, string> */
    private function savedFilterOptions(): array
    {
        return $this->ownSavedFilters()->orderBy('name')->pluck('name', 'public_id')->all();
    }
}
