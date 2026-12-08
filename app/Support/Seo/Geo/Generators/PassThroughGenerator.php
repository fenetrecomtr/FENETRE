<?php

namespace App\Support\Seo\Geo\Generators;

use App\Support\Seo\Data\TextFileContext;

/** Otomatik gövdesi olmayan dosyalar (ads.txt, özel dosyalar): yalnızca elle içerik kullanılır. */
final class PassThroughGenerator implements TextFileGenerator
{
    public function generate(TextFileContext $context): string
    {
        return '';
    }
}
