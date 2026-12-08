<?php

namespace App\Support\Seo\Data;

use App\Models\SeoTextFile;
use App\Support\Seo\SiteIdentity;

/** Bir metin dosyası üretilirken üreticilere verilen bağlam. */
final readonly class TextFileContext
{
    public function __construct(
        public SeoTextFile $file,
        public SiteIdentity $site,
    ) {}

    /** Dosyanın dili; dil varyantı değilse site varsayılan dili. */
    public function locale(): string
    {
        return $this->file->locale ?: $this->site->defaultLocale();
    }
}
