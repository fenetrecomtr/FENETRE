<?php

namespace Tests\Support\Site\Handlers;

use App\Site\Rendering\Handlers\SiteHandler;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Support\Seo\Data\PageSeoInput;

/** Test işleyicisi: her bağlama uyar, öncelik 1. */
final class LowHandler implements SiteHandler
{
    public function supports(SiteContext $context): bool
    {
        return true;
    }

    public function priority(): int
    {
        return 1;
    }

    public function handle(SiteContext $context): SitePage
    {
        return new SitePage('site.pages.generic', [], new PageSeoInput(path: '/', locale: $context->locale));
    }
}
