<?php

namespace App\Site\Exceptions;

use App\Site\Routing\SiteUrlPolicy;
use RuntimeException;

/** İstenen yol, aynı dilde başka bir içeriğe ait. */
final class SlugConflictException extends RuntimeException
{
    public function __construct(public readonly string $locale, public readonly string $path)
    {
        parent::__construct(__('cms.errors.slug_conflict', ['path' => app(SiteUrlPolicy::class)->path($locale, $path)]));
    }
}
