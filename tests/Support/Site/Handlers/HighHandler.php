<?php

namespace Tests\Support\Site\Handlers;

use App\Site\Rendering\Handlers\SiteHandler;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Support\Seo\Data\PageSeoInput;

/** Test işleyicisi: yalnız `special` türünde uyar, öncelik 10. */
final class HighHandler implements SiteHandler
{
    public function supports(SiteContext $context): bool
    {
        return $context->kind === 'special';
    }

    public function priority(): int
    {
        return 10;
    }

    public function handle(SiteContext $context): SitePage
    {
        return new SitePage('site.pages.generic', [], new PageSeoInput(path: '/', locale: $context->locale));
    }
}
