<?php

namespace App\Site\Rendering\Sections\Content;

use App\Site\Rendering\Sections\Content\Support\ContentMapper;
use App\Site\Rendering\Sections\Content\Support\ContentMedia;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SiteLinks;

/**
 * `download` bloğu -> dosya kartı: başlık, açıklama, tür ve boyut, indirme düğmesi. Adres medya kütüphanesinden
 * gelir ve `SiteLinks` süzgecinden geçer (güvensiz adres kart basmaz); dosya silinmişse blok basılmaz.
 */
final class DownloadSection extends ContentMapper
{
    public function __construct(
        private readonly ContentMedia $media,
        private readonly SiteLinks $links,
    ) {}

    public function key(): string
    {
        return 'download';
    }

    protected function view(): string
    {
        return 'download';
    }

    protected function viewData(array $data, SiteContext $context): ?array
    {
        $file = $this->media->file($data['media'] ?? null, $context->locale);
        $link = $file === null ? null : $this->links->resolve($file['url'], $context->locale);
        $title = $this->text($data, 'title');

        if ($file === null || $link === null || $title === '') {
            return null;
        }

        return [
            'file' => $file,
            'href' => $link->href,
            'title' => $title,
            'description' => $this->text($data, 'description'),
            'label' => $this->text($data, 'button_label') ?: __('site_sections_content.download_button', [], $context->locale),
        ];
    }
}
