<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;

/** `quote` bloğu -> `ui.quote`. Sayfadaki çift sıralı alıntı sol çizgili, tek sıralı alıntı kartlıdır. */
final class QuoteMapper extends MarketingMapper
{
    public function key(): string
    {
        return 'quote';
    }

    protected function view(): string
    {
        return 'quote';
    }

    protected function viewData(array $data, SiteContext $context, int $index): ?array
    {
        $text = $this->text($data, 'text');

        if ($text === '') {
            return null;
        }

        return [
            'text' => $text,
            'source' => $this->text($data, 'source'),
            'variant' => $index % 2 === 0 ? 'default' : 'card',
        ];
    }
}
