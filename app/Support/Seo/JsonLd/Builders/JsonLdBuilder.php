<?php

namespace App\Support\Seo\JsonLd\Builders;

/** Bir JSON-LD düğümü üretir; uygulanamıyorsa null döner ve grafikten atlanır. */
interface JsonLdBuilder
{
    /** @return array<string, mixed>|null */
    public function build(): ?array;
}
