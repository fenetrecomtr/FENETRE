<?php

namespace App\Site\Rendering\Sections\Content;

use App\Site\Rendering\Sections\Content\Support\ContentMapper;
use App\Site\Rendering\Sections\Content\Support\HeadingOutline;
use App\Site\Rendering\Sections\Content\Support\LegalEntityRows;
use App\Site\Rendering\SiteContext;

/**
 * `legal_notice` bloğu -> künye tablosu (`ui.description-list`). Satırlar panel ayarlarından (`LegalEntityRows`)
 * gelir; tanımlı olmayan alan satır üretmez. Satır da giriş metni de yoksa blok basılmaz.
 */
final class LegalNoticeSection extends ContentMapper
{
    private const VARIANTS = ['impressum', 'privacy', 'kvkk'];

    public function __construct(
        private readonly LegalEntityRows $entity,
        private readonly HeadingOutline $outline,
    ) {}

    public function key(): string
    {
        return 'legal_notice';
    }

    protected function view(): string
    {
        return 'legal-notice';
    }

    protected function viewData(array $data, SiteContext $context): ?array
    {
        $rows = $this->entity->rows($context->locale);
        $intro = $this->text($data, 'intro');

        if ($rows === [] && $intro === '') {
            return null;
        }

        $variant = in_array($data['variant'] ?? null, self::VARIANTS, true) ? $data['variant'] : self::VARIANTS[0];
        $title = __('site_sections_content.legal_notice.'.$variant, [], $context->locale);
        $scope = $this->outline->for($context);
        $id = $scope->claim($title);
        $scope->register($id, $title, 2);

        return [
            'uid' => $id,
            'title' => $title,
            'intro' => $intro,
            'rows' => $rows,
            'embedded' => $scope->isEmbedded(),
        ];
    }
}
