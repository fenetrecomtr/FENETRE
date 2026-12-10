<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;
use App\Site\Rendering\SiteContext;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use ReflectionClass;

/**
 * Blok kayıt defteri: `Blocks/*Block.php` sınıflarını dizinden otomatik bulur (elle kayıt yok).
 * İçeriğin blok listesini (Filament Builder biçimi: `[['type' => ..., 'data' => [...]], ...]`) doğrular,
 * ve arama dizini / Markdown ikizi / yapısal veri için metin ve düğüm çıkarır. Bu çıktılar görünürlük penceresine
 * (`BlockWindow`) uyar: pencere dışı blok metne, ikize ve yapısal veriye girmez.
 */
final class BlockRegistry
{
    /** @var array<string, Block>|null */
    private ?array $blocks = null;

    public function __construct(
        private readonly Container $container,
        private readonly ?string $directory = null,
        private readonly string $namespace = 'App\\Site\\Blocks',
    ) {}

    /** @return array<string, Block> Blok anahtarı => blok. */
    public function all(): array
    {
        return $this->blocks ??= $this->discover();
    }

    public function get(string $key): ?Block
    {
        return $this->all()[$key] ?? null;
    }

    /** @return array<string, Block> Verilen kümede kullanılabilen bloklar. */
    public function forSet(BlockSet $set): array
    {
        return array_filter($this->all(), fn (Block $block): bool => in_array($set, $block->sets(), true));
    }

    /**
     * Blok listesini doğrular ve normalleştirir. Hatalar `blocks.{sıra}.data.{alan}` anahtarıyla toplanır.
     *
     * @param  array<int|string, mixed>  $blocks
     * @return list<array{type: string, data: array<string, mixed>}>
     *
     * @throws ValidationException
     */
    public function validateBlocks(array $blocks, ?BlockSet $set = null): array
    {
        $normalized = [];
        $errors = [];
        $counts = [];

        foreach (array_values($blocks) as $index => $item) {
            $type = is_array($item) ? (string) ($item['type'] ?? '') : '';
            $block = $this->get($type);

            if ($block === null) {
                $errors["blocks.{$index}.type"] = [__('cms.errors.block_unknown', ['type' => $type])];

                continue;
            }

            if ($set !== null && ! in_array($set, $block->sets(), true)) {
                $errors["blocks.{$index}.type"] = [__('cms.errors.block_not_allowed', ['block' => $block->label()])];

                continue;
            }

            $counts[$type] = ($counts[$type] ?? 0) + 1;

            if ($block->maxPerContent() !== null && $counts[$type] > $block->maxPerContent()) {
                $errors["blocks.{$index}.type"] = [__('cms.errors.block_limit', ['block' => $block->label(), 'max' => $block->maxPerContent()])];

                continue;
            }

            try {
                $normalized[] = ['type' => $type, 'data' => $block->validate((array) ($item['data'] ?? []))];
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $field => $messages) {
                    $errors["blocks.{$index}.data.{$field}"] = $messages;
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $normalized;
    }

    /**
     * Blokların birleşik düz metni (arama dizini, okuma süresi). Bilinmeyen bloklar sessizce atlanır.
     *
     * @param  array<int|string, mixed>  $blocks
     * @param  bool  $windowed  Kapalıysa pencere dışı bloklar da sayılır (kaydedilen türetilmiş alanlar için).
     */
    public function searchText(array $blocks, bool $windowed = true): string
    {
        return $this->collect($windowed ? $this->window()->visible($blocks) : $blocks, fn (Block $block, array $data): string => $block->searchText($data), ' ');
    }

    /**
     * Blokların Markdown çıktısı (GEO Markdown ikizi).
     *
     * @param  array<int|string, mixed>  $blocks
     * @param  SiteContext  $context  Veri destekli blokların dili ve fiyat seçimi.
     */
    public function markdown(array $blocks, SiteContext $context): string
    {
        return $this->collect($this->window()->visible($blocks), fn (Block $block, array $data): string => $block->markdown($data, $context), "\n\n");
    }

    /**
     * Blokların yapısal veri katkıları (`@id`'ye göre tekilleştirilmiş).
     *
     * @param  array<int|string, mixed>  $blocks
     * @return list<array<string, mixed>>
     */
    public function jsonLd(array $blocks, SiteContext $context): array
    {
        $nodes = [];

        foreach ($this->each($this->window()->forContext($blocks, $context)) as [$block, $data]) {
            foreach ($block->jsonLd($data, $context) as $node) {
                $nodes[$node['@id'] ?? md5(json_encode($node, JSON_THROW_ON_ERROR))] = $node;
            }
        }

        return array_values($nodes);
    }

    /**
     * @param  array<int|string, mixed>  $blocks
     * @param  callable(Block, array<string, mixed>): string  $extract
     */
    private function collect(array $blocks, callable $extract, string $glue): string
    {
        $parts = [];

        foreach ($this->each($blocks) as [$block, $data]) {
            $text = trim($extract($block, $data));

            if ($text !== '') {
                $parts[] = $text;
            }
        }

        return implode($glue, $parts);
    }

    /**
     * @param  array<int|string, mixed>  $blocks
     * @return iterable<array{0: Block, 1: array<string, mixed>}>
     */
    private function each(array $blocks): iterable
    {
        foreach ($blocks as $item) {
            $block = is_array($item) ? $this->get((string) ($item['type'] ?? '')) : null;

            if ($block !== null) {
                yield [$block, (array) ($item['data'] ?? [])];
            }
        }
    }

    private function window(): BlockWindow
    {
        return $this->container->make(BlockWindow::class);
    }

    /** @return array<string, Block> */
    private function discover(): array
    {
        $directory = $this->directory ?? app_path('Site/Blocks');
        $blocks = [];

        foreach (File::glob($directory.'/*Block.php') as $file) {
            $class = $this->namespace.'\\'.basename($file, '.php');

            if (! is_subclass_of($class, Block::class) || (new ReflectionClass($class))->isAbstract()) {
                continue;
            }

            $block = $this->container->make($class);
            $blocks[$block->key()] = $block;
        }

        ksort($blocks);

        return $blocks;
    }
}
