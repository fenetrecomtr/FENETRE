<?php

namespace App\Filament\Resources\Cms\Redirects;

use App\Enums\Cms\RedirectStatus;
use App\Filament\Resources\Cms\CmsResource;
use App\Filament\Resources\Cms\Redirects\Pages\CreateRedirect;
use App\Filament\Resources\Cms\Redirects\Pages\EditRedirect;
use App\Filament\Resources\Cms\Redirects\Pages\ListRedirects;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Cms\Redirect;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Elle tanımlanan yönlendirmeler (301/302/307/308) ve kaldırıldı (410) kayıtları. Kaynak yol dil köküne göredir;
 * kapsam "tüm diller" ya da tek dildir. Hedef güvenliği (yalnız site içi veya izinli alan adı) modelde zorlanır.
 */
class RedirectResource extends CmsResource
{
    use UsesReadableRouteKey;

    protected static ?string $model = Redirect::class;

    protected static string $labelGroup = 'redirects';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static ?int $navigationSort = 80;

    protected static function recordTitle(Model $record): string
    {
        return $record instanceof Redirect ? '/'.ltrim($record->from_path, '/') : '';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('locale_scope')
                ->label(__('cms_panel.redirects.scope'))
                ->options(['*' => __('cms_panel.redirects.all_languages'), ...config('locales.supported')])
                ->default('*')
                ->required()
                ->native(false),
            TextInput::make('from_path')
                ->label(__('cms_panel.redirects.from'))
                ->helperText(__('cms_panel.redirects.from_hint'))
                ->prefix('/')
                ->required()
                ->maxLength(191),
            Select::make('status_code')
                ->label(__('cms_panel.redirects.status'))
                ->options(collect(RedirectStatus::cases())->mapWithKeys(fn (RedirectStatus $status): array => [$status->value => $status->label()])->all())
                ->default(RedirectStatus::MovedPermanently->value)
                ->required()
                ->live()
                ->native(false),
            TextInput::make('to_url')
                ->label(__('cms_panel.redirects.to'))
                ->helperText(__('cms_panel.redirects.to_hint'))
                ->maxLength(2048)
                ->visible(fn (Get $get): bool => (int) $get('status_code') !== RedirectStatus::Gone->value)
                ->required(fn (Get $get): bool => (int) $get('status_code') !== RedirectStatus::Gone->value),
            Textarea::make('note')->label(__('cms_panel.redirects.note'))->rows(2)->maxLength(255),
            Toggle::make('is_active')->label(__('cms_panel.fields.is_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from_path')->label(__('cms_panel.redirects.from'))->prefix('/')->searchable()->fontFamily('mono'),
                TextColumn::make('to_url')->label(__('cms_panel.redirects.to'))->searchable()->limit(60)->placeholder('-'),
                TextColumn::make('status_code')->label(__('cms_panel.redirects.status'))->badge()->formatStateUsing(fn (RedirectStatus $state): string => (string) $state->value)->sortable(),
                TextColumn::make('locale_scope')->label(__('cms_panel.redirects.scope'))->formatStateUsing(fn (string $state): string => $state === '*' ? __('cms_panel.redirects.all_languages') : strtoupper($state)),
                TextColumn::make('hits')->label(__('cms_panel.redirects.hits'))->numeric()->sortable(),
                TextColumn::make('last_hit_at')->label(__('cms_panel.redirects.last_hit'))->dateTime()->sortable()->toggleable(),
                IconColumn::make('is_active')->label(__('cms_panel.fields.is_active'))->boolean(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status_code')->label(__('cms_panel.redirects.status'))->options(collect(RedirectStatus::cases())->mapWithKeys(fn (RedirectStatus $status): array => [$status->value => $status->label()])->all()),
                TernaryFilter::make('is_active')->label(__('cms_panel.fields.is_active')),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('activate')
                        ->label(__('cms_panel.redirects.activate'))
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->authorizeIndividualRecords('update')
                        ->action(fn (Collection $records) => self::setActive($records, true))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('deactivate')
                        ->label(__('cms_panel.redirects.deactivate'))
                        ->icon(Heroicon::OutlinedXCircle)
                        ->authorizeIndividualRecords('update')
                        ->action(fn (Collection $records) => self::setActive($records, false))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Toplu etkinleştirme/pasifleştirme. Model her kayıtta hedefi doğrular; hedefi artık geçersiz olan kayıt (örn. izinli
     * alan adı listesinden çıkarılmış dış adres) toplu işlemi yarıda kesmez, atlanır ve sayısı bildirilir.
     *
     * @param  Collection<int, Redirect>  $records
     */
    private static function setActive(Collection $records, bool $active): void
    {
        $failed = 0;

        foreach ($records as $record) {
            try {
                $record->update(['is_active' => $active]);
            } catch (InvalidArgumentException) {
                $failed++;
            }
        }

        if ($failed > 0) {
            Notification::make()->warning()->title(trans_choice('cms_panel.redirects.bulk_failed', $failed))->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRedirects::route('/'),
            'create' => CreateRedirect::route('/create'),
            'edit' => EditRedirect::route('/{record}/edit'),
        ];
    }
}
