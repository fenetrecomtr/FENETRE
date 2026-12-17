<?php

namespace App\Site\Rendering\Sections\Content;

use App\Site\Rendering\Sections\Content\Support\ContentMapper;
use App\Site\Rendering\Sections\Content\Support\FaqCatalog;
use App\Site\Rendering\Sections\Content\Support\HeadingOutline;
use App\Site\Rendering\SiteContext;

/**
 * `faq` bloğu -> SSS bölümü (`faq-split` düzeni: solda yapışkan başlık, sağda akordeon). Maddeler `FaqCatalog`'dan
 * gelir (etkin grup, etkin ve o dilde sorusu olan maddeler). Yapısal veri (FAQPage) blok sınıfından ve sayfa
 * işleyicisinden gelir; bu eşleyici yalnız görünümü basar.
 */
final class FaqSection extends ContentMapper
{
    public function __construct(
        private readonly FaqCatalog $catalog,
        private readonly HeadingOutline $outline,
    ) {}

    public function key(): string
    {
        return 'faq';
    }

    protected function view(): string
    {
        return 'faq';
    }

    protected function viewData(array $data, SiteContext $context): ?array
    {
        $group = $this->catalog->group($data['group_id'] ?? null, $context, (bool) ($data['only_featured'] ?? false));

        if ($group === null) {
            return null;
        }

        $title = $this->text($data, 'title') ?: $group['name'];
        // Bloktaki açıklama ve düğme, grubun kendi açıklamasını ve düğmesini geçersiz kılar (boşsa grubunki kullanılır).
        $action = $this->catalog->action($this->text($data, 'action_label'), $this->text($data, 'action_url'), $context) ?? $group['action'];

        return [
            'uid' => $this->outline->for($context)->claim('faq-block-'.$group['key']),
            'title' => $title,
            'intro' => $this->text($data, 'intro') ?: $group['description'],
            'actions' => $action === null ? [] : [$action],
            'items' => $group['items'],
            'headingTag' => 'h2',
            'framed' => false,
        ];
    }
}
