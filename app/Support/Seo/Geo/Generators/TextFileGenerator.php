<?php

namespace App\Support\Seo\Geo\Generators;

use App\Support\Seo\Data\TextFileContext;

/** Bir metin dosyasının otomatik gövdesini üretir; elle üst/alt ekleri sarmalayıcı (TextFileRenderer) ekler. */
interface TextFileGenerator
{
    public function generate(TextFileContext $context): string;
}
