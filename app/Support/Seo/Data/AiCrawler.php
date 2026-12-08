<?php

namespace App\Support\Seo\Data;

use App\Support\Seo\Enums\CrawlerPurpose;
use App\Support\Seo\Enums\CrawlerRule;

/** Kayıt defterindeki tek bir yapay zekâ tarayıcısı. */
final readonly class AiCrawler
{
    public function __construct(
        public string $token,
        public string $owner,
        public CrawlerPurpose $purpose,
        public string $docsUrl,
        /** Kayıt defteri varsayılanı; null ise "ai_crawler_default" ayarı geçerlidir. */
        public ?CrawlerRule $default,
    ) {}
}
