<?php

namespace Tests\Support\Site\HandlersTied;

use App\Site\Rendering\Handlers\SiteHandler;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Support\Seo\Data\PageSeoInput;

/** Test işleyicisi: her bağlama uyar, öncelik 5; ikisi birlikte belirsizlik üretir. */
final class TieAHandler implements SiteHandler
{
    public function supports(SiteContext $context): bool
    {
        return true;
    }

    public function priority(): int
    {
        return 5;
    }

    public function handle(SiteContext $context): SitePage
    {
        return new SitePage('site.pages.generic', [], new PageSeoInput(path: '/', locale: $context->locale));
    }
}
