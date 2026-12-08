<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Site\Rendering\Sections\Marketing\Support\ButtonRows;
use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;

/** `cta_banner` bloğu -> `cta-band`. Sayfadaki çift sıralı bant vurgu zeminli, tek sıralı bant nötr zeminlidir. */
final class CtaBannerMapper extends MarketingMapper
{
    public function __construct(private readonly ButtonRows $buttons) {}

    public function key(): string
    {
        return 'cta_banner';
    }

    protected function view(): string
    {
        return 'cta-banner';
    }

    protected function viewData(array $data, SiteContext $context, int $index): ?array
    {
        $title = $this->text($data, 'title');

        if ($title === '') {
            return null;
        }

        return [
            'title' => $title,
            'text' => $this->text($data, 'text'),
            'actions' => $this->buttons->actions($data['buttons'] ?? null, $context->locale),
            'tone' => $index % 2 === 0 ? 'brand' : 'muted',
        ];
    }
}
