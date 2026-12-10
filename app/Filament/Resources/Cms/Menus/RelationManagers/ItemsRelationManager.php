<?php

namespace App\Filament\Resources\Cms\Menus\RelationManagers;

use App\Enums\Cms\MenuItemType;
use App\Filament\Forms\Cms\LocaleTabs;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\MenuItem;
use App\Models\Cms\Page;
use App\Site\Blocks\Rules\SafeUrl;
use App\Support\Media\MediaUploader;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Menü öğeleri: sürükle-bırakla sıralanır, en çok iki seviyedir (üst öğe + alt öğe). Hedef; yayımlı sayfa, katalog
 * profili, rota adı, güvenli bir adres (`SafeUrl`) ya da bağlantısız grup başlığıdır. Etiket boşsa hedefin başlığı kullanılır.
 */
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('cms_manage.menus.items');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')
                ->label(__('cms_manage.menus.type'))
                ->options(collect(MenuItemType::cases())->mapWithKeys(fn (MenuItemType $type): array => [$type->value => $type->label()])->all())
                ->default(MenuItemType::Page->value)
                ->required()
                ->live()
                ->native(false),
            Select::make('target_id')
                ->label(__('cms_manage.menus.target'))
                ->options(fn (Get $get): array => $this->targets((string) $get('type')))
                ->searchable()
                ->native(false)
                ->required()
                ->visible(fn (Get $get): bool => in_array($get('type'), [MenuItemType::Page->value, MenuItemType::CatalogProfile->value], true)),
            TextInput::make('url')
                ->label(fn (Get $get): string => $get('type') === MenuItemType::Route->value ? __('cms_manage.menus.route_name') : __('cms_manage.menus.url'))
                ->maxLength(2048)
                ->required()
                ->rules(fn (Get $get): array => $get('type') === MenuItemType::Url->value ? [new SafeUrl] : [])
                ->visible(fn (Get $get): bool => in_array($get('type'), [MenuItemType::Url->value, MenuItemType::Route->value], true)),
            Select::make('parent_id')
                ->label(__('cms_manage.menus.parent'))
                ->helperText(__('cms_manage.menus.parent_hint'))
                ->options(fn (?Model $record): array => $this->parentOptions($record))
                ->rules([
                    // Model koruması (`MenuItem::booted`) ile aynı kural; ihlal 500 yerine alan hatası olarak görünür.
                    fn (?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        if (blank($value)) {
                            return;
                        }

                        $selfParent = $record !== null && (int) $value === $record->getKey();
                        $parentIsChild = MenuItem::query()->whereKey($value)->whereNotNull('parent_id')->exists();
                        $hasChildren = $record !== null && MenuItem::query()->where('parent_id', $record->getKey())->exists();

                        if ($selfParent || $parentIsChild || $hasChildren) {
                            $fail(__('cms.errors.menu_depth'));
                        }
                    },
                ])
                ->native(false),
            LocaleTabs::make('labels', fn (string $locale): array => [
                TextInput::make("label.{$locale}")->label(__('cms_manage.menus.label'))->maxLength(80),
                TextInput::make("description.{$locale}")->label(__('cms_manage.menus.description'))->maxLength(160),
            ], 'label.{locale}'),
            SpatieMediaLibraryFileUpload::make('image')
                ->label(__('cms_manage.menus.image'))
                ->helperText(__('cms_manage.menus.image_hint'))
                ->collection(MenuItem::MEDIA_COLLECTION)
                ->image()
                ->acceptedFileTypes(MediaUploader::IMAGE_TYPES)
                ->maxSize(MediaUploader::MAX_KILOBYTES)
                ->preserveFilenames(),
            TextInput::make('icon')->label(__('cms_manage.menus.icon'))->helperText(__('cms_manage.menus.icon_hint'))->maxLength(80)->regex('/^heroicon-[a-z0-9-]+$/'),
            Toggle::make('is_cta')->label(__('cms_manage.menus.is_cta')),
            Toggle::make('open_new_tab')->label(__('cms_manage.menus.new_tab')),
            Toggle::make('is_active')->label(__('cms_panel.fields.is_active'))->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->columns([
                TextColumn::make('label')
                    ->label(__('cms_manage.menus.label'))
                    ->state(fn (MenuItem $record): string => ($record->parent_id === null ? '' : '— ').$this->labelOf($record)),
                TextColumn::make('type')->label(__('cms_manage.menus.type'))->badge()->formatStateUsing(fn ($state): string => $state->label()),
                IconColumn::make('is_cta')->label(__('cms_manage.menus.is_cta'))->boolean(),
                IconColumn::make('is_active')->label(__('cms_panel.fields.is_active'))->boolean(),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->orderBy('sort_order'))
            ->reorderable('sort_order')
            ->headerActions([CreateAction::make()->mutateDataUsing(fn (array $data): array => [...$data, 'sort_order' => (int) MenuItem::query()->where('menu_id', $this->getOwnerRecord()->getKey())->max('sort_order') + 1])])
            ->recordActions([
                EditAction::make()->mutateRecordDataUsing(fn (array $data, MenuItem $record): array => [
                    ...$data,
                    'label' => $record->getTranslations('label'),
                    'description' => $record->getTranslations('description'),
                ]),
                DeleteAction::make(),
            ]);
    }

    /** Öğenin varsayılan dildeki etiketi; boşsa hedef türü adı. */
    private function labelOf(MenuItem $item): string
    {
        $label = trim((string) $item->getTranslation('label', (string) config('locales.default'), false));

        return $label !== '' ? $label : $item->type->label();
    }

    /** @return array<int, string> */
    private function targets(string $type): array
    {
        $default = (string) config('locales.default');

        return match ($type) {
            MenuItemType::Page->value => Page::query()->with('translations')->get()
                ->mapWithKeys(fn (Page $page): array => [$page->getKey() => (string) ($page->translationFor($default)?->displayTitle() ?: $page->kind->label())])
                ->all(),
            MenuItemType::CatalogProfile->value => CatalogProfile::query()->with('translations')->get()
                ->mapWithKeys(fn (CatalogProfile $profile): array => [$profile->getKey() => (string) ($profile->translationFor($default)?->displayTitle() ?: $profile->profilable_type->value.' #'.$profile->profilable_id)])
                ->all(),
            default => [],
        };
    }

    /**
     * Yalnız üst düzey öğeler üst öğe olabilir (en çok iki seviye); düzenlenen öğenin kendisi hariçtir.
     *
     * @return array<int, string>
     */
    private function parentOptions(?Model $record): array
    {
        return MenuItem::query()
            ->where('menu_id', $this->getOwnerRecord()->getKey())
            ->whereNull('parent_id')
            ->when($record, fn (Builder $query) => $query->whereKeyNot($record->getKey()))
            ->orderBy('sort_order')
            ->get()
            ->mapWithKeys(fn (MenuItem $item): array => [$item->getKey() => $this->labelOf($item)])
            ->all();
    }
}
