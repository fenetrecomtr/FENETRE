<?php

namespace App\Filament\RelationManagers;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Models\ModulePrice;
use App\Models\PlanPrice;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Plan ve modül fiyat satırları: her (para birimi, dönem) çifti için tek tutar.
 * Tutar ondalık metin olarak saklanır; float kullanılmaz.
 */
abstract class PriceRelationManager extends RelationManager
{
    protected static string $relationship = 'prices';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('catalog.fields.prices');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('currency')
                ->label(__('catalog.fields.currency'))
                ->options(Currency::class)
                ->required()
                ->live(),
            Select::make('billing_period')
                ->label(__('catalog.fields.period'))
                ->options(BillingPeriod::class)
                ->required()
                ->rules([
                    fn (Get $get, ?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        $duplicate = $this->getRelationship()
                            ->where('currency', $get('currency'))
                            ->where('billing_period', $value)
                            ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                            ->exists();

                        if ($duplicate) {
                            $fail(__('catalog.validation.duplicate_price'));
                        }
                    },
                ]),
            TextInput::make('amount')
                ->label(__('catalog.fields.amount'))
                ->required()
                ->numeric()
                ->minValue(0)
                ->maxValue(999999999999999)
                ->rule('decimal:0,4'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->pluralModelLabel(__('catalog.fields.prices'))
            ->modelLabel(__('catalog.fields.price_row'))
            ->columns([
                TextColumn::make('currency')->label(__('catalog.fields.currency'))->badge()->formatStateUsing(fn (Currency $state): string => $state->value)->sortable(),
                TextColumn::make('billing_period')->label(__('catalog.fields.period'))->badge()->sortable(),
                TextColumn::make('amount')->label(__('catalog.fields.amount'))->sortable()
                    ->state(fn (PlanPrice|ModulePrice $record): string => $record->money()->format(app()->getLocale())),
            ])
            ->defaultSort('currency')
            ->headerActions([CreateAction::make()->modelLabel(__('catalog.fields.price_row'))])
            ->recordActions([EditAction::make()->iconButton()->modelLabel(__('catalog.fields.price_row')), DeleteAction::make()->iconButton()->modelLabel(__('catalog.fields.price_row'))])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
