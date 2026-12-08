<?php

namespace App\Site\Publishing\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/** İçerik bir dilde yayından kalktı (taslağa alındı ya da arşivlendi). */
final class ContentUnpublished
{
    use Dispatchable;

    public function __construct(public readonly Model $content, public readonly string $locale, public readonly bool $archived = false) {}
}
