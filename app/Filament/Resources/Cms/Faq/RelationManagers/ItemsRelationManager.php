<?php

namespace App\Filament\Resources\Cms\Faq\RelationManagers;

use App\Filament\Forms\Cms\LocaleTabs;
use App\Models\Cms\FaqItem;
use App\Site\Blocks\RichTextSanitizer;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Bir grubun soruları: sürükle-bırakla sıralanır, her dilde soru ve cevap yazılır. Sorusu girilmemiş dilde
 * öğe genel sitede görünmez. Cevap kısıtlı zengin metindir ve kayıtta temizleyiciden geçer.
 */
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('cms_panel.faq.questions');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            LocaleTabs::make('qa', fn (string $locale): array => [
                TextInput::make("question.{$locale}")
                    ->label(__('cms_panel.faq.question'))
                    ->maxLength(300)
                    ->required(LocaleTabs::isDefault($locale)),
                RichEditor::make("answer.{$locale}")
                    ->label(__('cms_panel.faq.answer'))
                    ->toolbarButtons([['bold', 'italic', 'link'], ['bulletList', 'orderedList'], ['undo', 'redo']])
                    ->preventFileAttachmentPathTampering()
                    ->maxLength(5000)
                    ->required(LocaleTabs::isDefault($locale))
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? app(RichTextSanitizer::class)->clean($state) : null),
            ], 'question.{locale}'),
            Toggle::make('is_featured')->label(__('cms_panel.faq.featured')),
            Toggle::make('is_active')->label(__('cms_panel.fields.is_active'))->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('question')
            ->columns([
                TextColumn::make('question')
                    ->label(__('cms_panel.faq.question'))
                    ->state(fn (FaqItem $record): string => (string) $record->getTranslation('question', config('locales.default')))
                    ->wrap()
                    ->limit(120),
                IconColumn::make('is_featured')->label(__('cms_panel.faq.featured'))->boolean(),
                IconColumn::make('is_active')->label(__('cms_panel.fields.is_active'))->boolean(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->headerActions([CreateAction::make()->mutateDataUsing(fn (array $data): array => [...$data, 'sort_order' => (int) FaqItem::query()->where('group_id', $this->getOwnerRecord()->getKey())->max('sort_order') + 1])])
            ->recordActions([
                EditAction::make()->mutateRecordDataUsing(fn (array $data, FaqItem $record): array => [
                    ...$data,
                    'question' => $record->getTranslations('question'),
                    'answer' => $record->getTranslations('answer'),
                ]),
                DeleteAction::make(),
            ]);
    }
}
