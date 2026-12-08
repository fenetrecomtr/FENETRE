<?php

namespace App\Filament\Resources\Ops\Deployments;

use App\Auth\Permission;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Ops\Deployments\Pages\ListDeployments;
use App\Models\Ops\Deployment;
use App\Services\Ops\Deploy\DeploymentStatus;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Sistem: sürümler (dağıtım geçmişi, salt okunur). Kayıtları yalnız sunucu betikleri (`ops:deploy:record`) yazar;
 * panelden oluşturma, düzenleme veya silme yoktur. Dağıtım dizini yolu ve paket özeti gösterilmez (sızıntı yüzeyi).
 *
 * Yetki: ayrı bir `deployments.view` izni tanımlanana dek sağlık görüntüleme izni kullanılır (tek değişim noktası).
 */
class DeploymentResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = Deployment::class;

    protected static ?string $slug = 'system/deployments';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRocketLaunch;

    protected static ?int $navigationSort = 66;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }

    public static function getModelLabel(): string
    {
        return __('ops_panel.deployments.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ops_panel.deployments.plural');
    }

    public static function canViewAny(): bool
    {
        return Gate::allows(Permission::SystemHealthView->value);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('version')->label(__('ops_panel.deployments.fields.version'))->fontFamily(FontFamily::Mono)->searchable(),
                TextColumn::make('status')->label(__('ops_panel.deployments.fields.status'))->badge()
                    ->formatStateUsing(fn (DeploymentStatus $state): string => __('ops_panel.deployments.status.'.$state->value))
                    ->color(fn (DeploymentStatus $state): string => match ($state) {
                        DeploymentStatus::Succeeded => 'success',
                        DeploymentStatus::Failed => 'danger',
                        DeploymentStatus::RolledBack => 'warning',
                        DeploymentStatus::Started => 'gray',
                    }),
                TextColumn::make('git_sha')->label(__('ops_panel.deployments.fields.git_sha'))->fontFamily(FontFamily::Mono)->limit(10)->placeholder('—'),
                TextColumn::make('migrations_ran')->label(__('ops_panel.deployments.fields.migrations'))->numeric(),
                TextColumn::make('failure_stage')->label(__('ops_panel.deployments.fields.failure_stage'))->placeholder('—'),
                TextColumn::make('started_at')->label(__('ops_panel.deployments.fields.started_at'))->dateTime()->sortable(),
                TextColumn::make('finished_at')->label(__('ops_panel.deployments.fields.finished_at'))->dateTime()->placeholder('—')->sortable(),
            ])
            ->defaultSort('started_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('ops_panel.deployments.fields.status'))
                    ->options(collect(DeploymentStatus::cases())->mapWithKeys(fn (DeploymentStatus $status): array => [$status->value => __('ops_panel.deployments.status.'.$status->value)])->all()),
            ]);
    }

    /** @return array<string, mixed> */
    public static function getPages(): array
    {
        return ['index' => ListDeployments::route('/')];
    }
}
