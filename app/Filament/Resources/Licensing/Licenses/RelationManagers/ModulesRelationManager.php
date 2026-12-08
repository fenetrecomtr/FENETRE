<?php

namespace App\Filament\Resources\Licensing\Licenses\RelationManagers;

use App\Enums\Billing\GrantSource;
use App\Enums\Licensing\ModuleGrantEffect;
use App\Filament\Actions\Licensing\LicenseAudit;
use App\Models\License;
use App\Models\LicenseModule;
use App\Models\Module;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

/**
 * Lisansa özel modül istisnaları: plana ek (`grant`) ya da plandan çıkarılan (`deny`) modül.
 * Bir lisans+modül çifti için tek satır bulunur; değişiklik geçmişi etkinlik günlüğündedir.
 */
class ModulesRelationManager extends RelationManager
{
    protected static string $relationship = 'modules';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('license_panel.tabs.modules');
    }

    /** Modül istisnaları kayıt sayfasında da düzenlenebilir (yetki `canManage` ile denetlenir). */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('module_id')
                ->label(__('license_panel.fields.module'))
                ->relationship('module', 'key')
                ->getOptionLabelFromRecordUsing(fn (Module $record): string => $record->getTranslation('name', app()->getLocale(), true).' ('.$record->key.')')
                ->searchable()
                ->preload()
                ->required()
                ->disabledOn('edit')
                ->unique(
                    table: LicenseModule::class,
                    column: 'module_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('license_id', $this->getOwnerRecord()->getKey()),
                )
                ->validationMessages(['unique' => __('license_panel.errors.module_taken')]),
            Select::make('effect')
                ->label(__('license_panel.fields.effect'))
                ->options(ModuleGrantEffect::class)
                ->default(ModuleGrantEffect::Grant->value)
                ->required()
                ->selectablePlaceholder(false),
            Textarea::make('reason')->label(__('license_panel.fields.reason'))->maxLength(255)->rows(2),
            DateTimePicker::make('starts_at')->label(__('license_panel.fields.starts_at'))->seconds(false)->native(false),
            DateTimePicker::make('expires_at')->label(__('license_panel.fields.expires_at'))->seconds(false)->native(false)->after('starts_at'),
        ])->columns(1);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->emptyStateHeading(__('license_panel.empty.modules'))
            ->modifyQueryUsing(fn ($query) => $query->with('module'))
            ->columns([
                TextColumn::make('module.name')->label(__('license_panel.fields.module')),
                TextColumn::make('module.key')->label(__('license_panel.fields.module_key'))->fontFamily(FontFamily::Mono)->searchable(),
                TextColumn::make('effect')->label(__('license_panel.fields.effect'))->badge(),
                TextColumn::make('source')->label(__('license_panel.fields.source'))->badge()->toggleable(),
                TextColumn::make('expires_at')->label(__('license_panel.fields.expires_at'))->dateTime()->placeholder(__('license_panel.never_expires')),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('license_panel.actions.add_module'))
                    ->mutateDataUsing(fn (array $data): array => $data + ['source' => GrantSource::Manual->value])
                    ->visible(fn (): bool => $this->canManage()),
            ])
            ->recordActions([
                EditAction::make()->iconButton()->visible(fn (): bool => $this->canManage()),
                DeleteAction::make()->iconButton()->visible(fn (): bool => $this->canManage())
                    ->after(fn (LicenseModule $record) => LicenseAudit::record($this->getOwnerRecord(), 'module_removed', ['module_id' => $record->module_id])),
            ])
            ->toolbarActions([]);
    }

    /** Modül istisnası eklemek, lisansın değiştirilebilir (iptal edilmemiş) olmasını gerektirir. */
    private function canManage(): bool
    {
        $license = $this->getOwnerRecord();

        return $license instanceof License && auth()->user()?->can('update', $license) === true;
    }
}
