<?php

namespace App\Support\Seo\Data;

use Carbon\CarbonInterface;

/** llms.txt / llms-full.txt içinde yer alan tek bir içerik öğesi. */
final readonly class LlmsItem
{
    public function __construct(
        public string $title,
        /** Kamuya açık sayfa adresi; sayfa henüz yayımlanmadıysa null (llms.txt bağlantı yazmaz). */
        public ?string $url,
        public string $summary = '',
        /** llms-full.txt için Markdown gövde. */
        public string $markdown = '',
        public ?CarbonInterface $updatedAt = null,
        /** Sayfanın Markdown ikizi adresi; varsa llms.txt bağlantısı HTML yerine buna gider. */
        public ?string $markdownUrl = null,
    ) {}
}
