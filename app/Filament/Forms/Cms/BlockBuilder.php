<?php

namespace App\Filament\Forms\Cms;

use App\Enums\Cms\BlockSet;
use App\Site\Blocks\Block;
use App\Site\Blocks\BlockRegistry;
use Closure;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block as BuilderBlock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Sayfa oluşturucu: blok kayıt defterindeki bloklardan, içerik türüne uygun kümeyle Filament `Builder` üretir.
 * Bloklar sürükle-bırakla sıralanır; blok ekleme listesi ve alan şeması tek tanımdan (blok sınıfı) türer.
 */
final class BlockBuilder
{
    /**
     * @param  BlockSet|Closure(?Model): BlockSet  $set  Sabit küme ya da düzenlenen kayıttan küme türeten kapanış
     *                                                   (örn. sayfa türüne göre); yayın doğrulamasıyla aynı kümeyi sunmak için.
     */
    public static function for(string $path, BlockSet|Closure $set): Builder
    {
        $blocks = fn (?Model $record): array => array_map(
            fn (Block $block): BuilderBlock => self::block($block),
            array_values(app(BlockRegistry::class)->forSet($set instanceof Closure ? $set($record) : $set)),
        );

        return Builder::make($path)
            ->label(__('cms_panel.fields.blocks'))
            ->blocks($blocks)
            ->collapsible()
            ->collapsed()
            ->cloneable()
            ->reorderable()
            ->blockNumbers(false)
            ->blockPickerColumns(['default' => 2, 'lg' => 3])
            ->addActionLabel(__('cms_panel.blocks.add'))
            ->columnSpanFull();
    }

    private static function block(Block $block): BuilderBlock
    {
        $titleField = collect($block->schema())->first(fn ($field): bool => in_array($field->name, ['title', 'heading', 'headline', 'name'], true))?->name;

        $builderBlock = BuilderBlock::make($block->key())
            ->label(function (?array $state) use ($block, $titleField): string {
                $title = $titleField === null ? null : ($state[$titleField] ?? null);

                return is_string($title) && $title !== '' ? $block->label().': '.Str::limit($title, 50) : $block->label();
            })
            ->icon($block->icon())
            ->schema(BlockFieldComponents::forBlock($block))
            ->columns(2);

        if ($block->maxPerContent() !== null) {
            $builderBlock->maxItems($block->maxPerContent());
        }

        return $builderBlock;
    }
}
