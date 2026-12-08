<?php

namespace App\Site\Rendering\Sections\Content;

use App\Site\Rendering\Sections\Content\Support\ContentMapper;
use App\Site\Rendering\Sections\Content\Support\HeadingOutline;
use App\Site\Rendering\Sections\Content\Support\RichContent;
use App\Site\Rendering\SiteContext;

/**
 * `rich_text` bloğu -> `ui.prose`. Başlıklara sunucuda kimlik eklenir; metin uzunsa (yeterince başlık ve karakter)
 * üstüne `ui.table-of-contents` konur. Sayfa düzeyinde içindekiler kuran şablonlarda (yasal sayfa) blok yalnız
 * başlıkları kaydeder, kabını ve kendi içindekilerini basmaz.
 */
final class RichTextSection extends ContentMapper
{
    /** İçindekilerin görünmesi için en az başlık sayısı ve düz metin uzunluğu (karakter). */
    private const TOC_MIN_HEADINGS = 3;

    private const TOC_MIN_LENGTH = 1500;

    public function __construct(
        private readonly RichContent $content,
        private readonly HeadingOutline $outline,
    ) {}

    public function key(): string
    {
        return 'rich_text';
    }

    protected function view(): string
    {
        return 'rich-text';
    }

    protected function viewData(array $data, SiteContext $context): ?array
    {
        $scope = $this->outline->for($context);
        $before = count($scope->items());
        $html = $this->content->prepare($this->text($data, 'body'), $context);

        if ($html === '') {
            return null;
        }

        $headings = array_slice($scope->items(), $before);
        $showToc = ! $scope->isEmbedded()
            && count($headings) >= self::TOC_MIN_HEADINGS
            && mb_strlen(strip_tags($html)) >= self::TOC_MIN_LENGTH;

        return [
            'html' => $html,
            'toc' => $showToc ? $headings : [],
            'embedded' => $scope->isEmbedded(),
        ];
    }
}
