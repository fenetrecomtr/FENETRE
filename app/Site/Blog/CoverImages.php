<?php

namespace App\Site\Blog;

use App\Models\Cms\PostTranslation;
use App\Site\Blocks\BlockWindow;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Yazının kapak görseli: gövdedeki ilk giriş (`hero`) ya da `image` bloğunun görseli. Liste sayfalarında görseller
 * tek sorguyla toplu çözülür (kart başına sorgu yok).
 */
final class CoverImages
{
    /** Kapak sayılan blok türü => görsel kimliğini taşıyan alan => alt metin alanı. */
    private const SOURCES = [
        'hero' => ['image', 'image_alt'],
        'image' => ['media', 'alt'],
    ];

    public function __construct(private readonly BlockWindow $window) {}

    /**
     * @param  Collection<int, PostTranslation>  $translations
     * @param  bool  $preview  Önizlemede pencere dışı blokların görseli de kapak olabilir.
     * @return array<int, array{url: string, alt: string, width: ?int, height: ?int}> Çeviri kimliği => görsel.
     */
    public function for(Collection $translations, string $locale, bool $preview = false): array
    {
        $wanted = [];

        foreach ($translations as $translation) {
            $source = $this->source($preview ? array_values($translation->blocks) : $this->window->visible($translation->blocks));

            if ($source !== null) {
                $wanted[$translation->getKey()] = $source;
            }
        }

        $media = Media::query()->whereIn('id', array_column($wanted, 'id'))->get()->keyBy('id');
        $covers = [];

        foreach ($wanted as $translationId => $source) {
            $item = $media->get($source['id']);

            if ($item === null) {
                continue;
            }

            $alt = $item->getCustomProperty('alt');
            $width = $item->getCustomProperty('width');
            $height = $item->getCustomProperty('height');

            $covers[$translationId] = [
                'url' => $item->getUrl(),
                'alt' => trim((string) ($source['alt'] ?: (is_array($alt) ? ($alt[$locale] ?? '') : $alt))),
                'width' => is_numeric($width) ? (int) $width : null,
                'height' => is_numeric($height) ? (int) $height : null,
            ];
        }

        return $covers;
    }

    /**
     * Gövdeden kapak olarak kullanılan ilk görsel bloğu çıkarır: aynı görsel yazı sayfasında hem kapakta hem gövdede
     * tekrarlanmasın diye çağıran, kapağı ayrıca bastığında kullanır.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<int, array<string, mixed>>
     */
    public function withoutCover(array $blocks): array
    {
        $index = $this->sourceIndex($blocks);

        if ($index !== null) {
            unset($blocks[$index]);
        }

        return array_values($blocks);
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array{id: int, alt: string}|null
     */
    private function source(array $blocks): ?array
    {
        $index = $this->sourceIndex($blocks);

        if ($index === null) {
            return null;
        }

        [$idField, $altField] = self::SOURCES[$blocks[$index]['type']];

        return ['id' => (int) $blocks[$index]['data'][$idField], 'alt' => trim((string) ($blocks[$index]['data'][$altField] ?? ''))];
    }

    /**
     * Kapak sayılan ilk bloğun sırası; yoksa null.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     */
    private function sourceIndex(array $blocks): ?int
    {
        foreach ($blocks as $index => $block) {
            [$idField] = self::SOURCES[$block['type'] ?? ''] ?? [null];

            if ($idField !== null && is_numeric($block['data'][$idField] ?? null)) {
                return $index;
            }
        }

        return null;
    }
}
