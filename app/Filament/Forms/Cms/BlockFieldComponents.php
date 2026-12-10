<?php

namespace App\Filament\Forms\Cms;

use App\Site\Blocks\Block;
use App\Site\Blocks\BlockField;
use App\Site\Blocks\FieldType;
use App\Site\Blocks\Rules\SafeUrl;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * Blok alan şemasını (`BlockField`) Filament form bileşenine çevirir. Doğrulama kuralları, varsayılanlar ve
 * sınırlar şemadan gelir; sunucu tarafı doğrulaması ayrıca `BlockRegistry` ile yayın kapısında yinelenir.
 */
final class BlockFieldComponents
{
    /** Her blokta bulunan ortak görünüm alanları: ayrı, kapalı bir bölümde toplanır. */
    private const COMMON = ['anchor', 'background', 'spacing', 'visible_from', 'visible_until'];

    /** @var list<list<string>> Zengin metin araç çubuğu: dosya eki ve ham HTML yok. */
    private const RICH_TOOLBAR = [
        ['bold', 'italic', 'underline', 'link'],
        ['h2', 'h3', 'h4'],
        ['blockquote', 'bulletList', 'orderedList'],
        ['table', 'undo', 'redo'],
    ];

    /**
     * Bloğun editör bileşenleri: önce bloğa özgü alanlar, ardından kapalı "Görünüm" bölümü.
     *
     * @return list<mixed>
     */
    public static function forBlock(Block $block): array
    {
        $specific = [];
        $common = [];

        foreach ($block->schema() as $field) {
            if (in_array($field->name, self::COMMON, true)) {
                $common[] = self::component($field);
            } else {
                $specific[] = self::component($field);
            }
        }

        return [
            ...$specific,
            Section::make(__('cms_panel.blocks.appearance'))
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->collapsed()
                ->compact()
                ->columns(2)
                ->schema($common),
        ];
    }

    public static function component(BlockField $field): mixed
    {
        $label = __('cms_panel.block_fields.'.$field->name);

        $component = match ($field->type) {
            FieldType::Text => TextInput::make($field->name)->maxLength($field->max),
            FieldType::Textarea => Textarea::make($field->name)->rows(3)->maxLength($field->max),
            FieldType::RichText => RichEditor::make($field->name)
                ->toolbarButtons(self::RICH_TOOLBAR)
                ->preventFileAttachmentPathTampering()
                ->maxLength($field->max)
                ->columnSpanFull(),
            FieldType::Url => TextInput::make($field->name)
                ->maxLength($field->max)
                ->placeholder(__('cms_panel.fields.url_placeholder'))
                ->rule(new SafeUrl),
            FieldType::Email => TextInput::make($field->name)->email()->maxLength($field->max),
            FieldType::Icon => Select::make($field->name)
                ->options(fn (): array => self::iconOptions())
                ->searchable()
                ->native(false),
            FieldType::Toggle => Toggle::make($field->name)->default((bool) $field->default),
            FieldType::Select => self::select($field),
            FieldType::Number => TextInput::make($field->name)
                ->numeric()
                ->integer()
                ->minValue((int) $field->min)
                ->maxValue((int) $field->max)
                ->default($field->default)
                ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) $state : null),
            FieldType::Media => MediaPicker::make($field->name),
            FieldType::Document => MediaPicker::make($field->name, documents: true),
            FieldType::Reference => Select::make($field->name)
                ->options(fn (): array => ReferenceOptions::for((string) $field->extra['exists']))
                ->getSearchResultsUsing(fn (string $search): array => ReferenceOptions::search((string) $field->extra['exists'], $search))
                ->getOptionLabelUsing(fn (mixed $value): ?string => ReferenceOptions::labels((string) $field->extra['exists'], [$value])[(int) $value] ?? null)
                ->searchable()
                ->native(false)
                ->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) $state : null),
            FieldType::ReferenceList => Select::make($field->name)
                ->options(fn (): array => ReferenceOptions::for((string) $field->extra['exists']))
                ->getSearchResultsUsing(fn (string $search): array => ReferenceOptions::search((string) $field->extra['exists'], $search))
                ->getOptionLabelsUsing(fn (array $values): array => ReferenceOptions::labels((string) $field->extra['exists'], $values))
                ->multiple()
                ->searchable()
                ->maxItems($field->max)
                ->dehydrateStateUsing(fn (mixed $state): array => array_map('intval', array_values((array) $state))),
            FieldType::StringList => TagsInput::make($field->name)
                ->splitKeys(['Enter'])
                ->nestedRecursiveRules(['string', 'max:'.($field->extra['item_max'] ?? 160)])
                ->rules($field->max === null ? [] : ['max:'.$field->max])
                ->dehydrateStateUsing(fn (mixed $state): array => array_values((array) $state)),
            FieldType::DateTime => DateTimePicker::make($field->name)->seconds(false)->native(false),
            FieldType::Repeater => self::repeater($field),
        };

        $component->label($label);

        if ($field->required && $field->type !== FieldType::Toggle) {
            $component->required();
        }

        return $component;
    }

    private static function select(BlockField $field): Select
    {
        $options = [];

        foreach ($field->options as $option) {
            $key = 'cms_panel.block_options.'.$option;
            $options[$option] = Lang::has($key) ? __($key) : (string) $option;
        }

        return Select::make($field->name)
            ->options($options)
            ->native(false)
            ->default($field->default)
            ->dehydrateStateUsing(fn (mixed $state): ?string => filled($state) ? (string) $state : null);
    }

    private static function repeater(BlockField $field): Repeater
    {
        $children = array_map(fn (BlockField $child): mixed => self::component($child), $field->children);
        $firstText = collect($field->children)->first(fn (BlockField $child): bool => $child->type === FieldType::Text);

        $repeater = Repeater::make($field->name)
            ->schema($children)
            ->columns(2)
            ->collapsible()
            ->cloneable()
            ->reorderable()
            ->addActionLabel(__('cms_panel.blocks.add_row'))
            ->minItems($field->min ?: null)
            ->maxItems($field->max)
            ->defaultItems($field->min ?? 0);

        if ($firstText !== null) {
            $repeater->itemLabel(fn (array $state): ?string => filled($state[$firstText->name] ?? null)
                ? Str::limit((string) $state[$firstText->name], 60)
                : null);
        }

        return $repeater;
    }

    /** @return array<string, string> Heroicons (outline) adı => okunur ad. */
    private static function iconOptions(): array
    {
        $options = [];

        foreach (Heroicon::cases() as $case) {
            // Enum değeri öneksizdir (`o-bolt`); blok verisi tam bileşen adını (`heroicon-o-bolt`) saklar.
            if (str_starts_with($case->value, 'o-')) {
                $options['heroicon-'.$case->value] = Str::headline(Str::after($case->value, 'o-'));
            }
        }

        return $options;
    }
}
