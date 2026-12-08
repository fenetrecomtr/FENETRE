<?php

namespace App\Site\Blog;

/**
 * Yazı listesinin süzgeci: kategori, etiket ya da yazar (hepsi boşsa tüm yazılar). `exceptPostId` listeden bir yazıyı
 * çıkarır (öne çıkan yazı akışta ikinci kez görünmesin diye).
 */
final readonly class PostFilter
{
    public function __construct(
        public ?int $categoryId = null,
        public ?int $tagId = null,
        public ?int $authorId = null,
        public ?int $exceptPostId = null,
    ) {}

    public static function category(int $id): self
    {
        return new self(categoryId: $id);
    }

    public static function tag(int $id): self
    {
        return new self(tagId: $id);
    }

    public static function author(int $id): self
    {
        return new self(authorId: $id);
    }

    /** Aynı süzgeç, verilen yazı hariç. */
    public function except(?int $postId): self
    {
        return new self($this->categoryId, $this->tagId, $this->authorId, $postId);
    }
}
