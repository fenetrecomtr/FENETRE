<?php

namespace App\Filament\Resources\Support\Holidays;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Support\Concerns\InSupportNavigation;
use App\Filament\Resources\Support\Concerns\TranslatedRecordData;
use App\Filament\Resources\Support\Holidays\Pages\ManageSupportHolidays;
use App\Filament\Support\TranslatableForm;
use App\Models\Support\SupportHoliday;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/** Destek tatilleri: SLA hesabında çalışma saati dışı sayılan günler (yıllık tekrar ve yarım gün desteği). */
class SupportHolidayResource extends Resource
{
    use InSupportNavigation, UsesReadableRouteKey;

    protected static ?string $model = SupportHoliday::class;

    protected static ?string $slug = 'support/holidays';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 6;

    public static function getModelLabel(): string
    {
        return __('support_panel.holidays.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support_panel.holidays.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof SupportHoliday ? $record->name : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TranslatableForm::tabs(['name' => 'text'], ['name' => __('support_panel.fields.name')]),
            DatePicker::make('date')->label(__('support_panel.holidays.date'))->required()->native(false)->unique(ignoreRecord: true),
            Toggle::make('is_recurring_yearly')->label(__('support_panel.holidays.recurring')),
            TimePicker::make('half_day_closes_at')->label(__('support_panel.holidays.half_day'))->seconds(false)->helperText(__('support_panel.holidays.half_day_help')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('support_panel.fields.name'))->searchable(),
                TextColumn::make('date')->label(__('support_panel.holidays.date'))->date()->sortable(),
                IconColumn::make('is_recurring_yearly')->label(__('support_panel.holidays.recurring'))->boolean(),
                TextColumn::make('half_day_closes_at')->label(__('support_panel.holidays.half_day'))->placeholder('—'),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([
                EditAction::make()->iconButton()->mutateRecordDataUsing(fn (array $data, Model $record): array => TranslatedRecordData::fill($record, $data)),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSupportHolidays::route('/')];
    }
}
