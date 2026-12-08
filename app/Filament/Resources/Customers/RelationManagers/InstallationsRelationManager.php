<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Monitoring\Monitors\MonitorResource;
use App\Models\Installation;
use App\Models\Monitoring\InstallationMonitor;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/** Müşterinin kurulumları: bir müşterinin birden fazla kurulumu olabilir; izleme durumu ve "İzle" bağlantısı burada görünür. */
class InstallationsRelationManager extends RelationManager
{
    protected static string $relationship = 'installations';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('customers.installations.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('label')->label(__('customers.installations.label'))->required()->maxLength(150),
            TextInput::make('domain')
                ->label(__('customers.installations.domain'))
                ->maxLength(253)
                ->regex('/^(?!-)[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/')
                ->extraInputAttributes(['class' => 'font-mono']),
            Textarea::make('notes')->label(__('customers.fields.notes'))->rows(3)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('monitor'))
            ->columns([
                TextColumn::make('label')->label(__('customers.installations.label'))->searchable(),
                TextColumn::make('domain')->label(__('customers.installations.domain'))->fontFamily(FontFamily::Mono)->copyable()->placeholder('—'),
                TextColumn::make('monitor.state')
                    ->label(__('monitoring_panel.fields.state'))
                    ->badge()
                    ->placeholder(__('monitoring_panel.customer.not_monitored'))
                    ->visible(fn (): bool => Gate::allows('viewAny', InstallationMonitor::class)),
                TextColumn::make('public_id')->label(__('customers.fields.public_id'))->fontFamily(FontFamily::Mono)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([CreateAction::make()->pluralModelLabel(__('customers.installations.title'))
                ->modelLabel(__('customers.installations.singular'))])
            ->recordActions([
                Action::make('watch')
                    ->label(__('monitoring_panel.customer.watch'))
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->tooltip(__('monitoring_panel.customer.watch'))
                    ->visible(fn (Installation $record): bool => $record->monitor !== null && Gate::allows('view', $record->monitor))
                    ->url(fn (Installation $record): string => MonitorResource::getUrl('view', ['record' => $record->monitor])),
                EditAction::make()->iconButton()->modelLabel(__('customers.installations.singular')),
                DeleteAction::make()->iconButton()->modelLabel(__('customers.installations.singular')),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
