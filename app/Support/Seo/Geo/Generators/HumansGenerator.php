<?php

namespace App\Support\Seo\Geo\Generators;

use App\Support\Seo\Data\TextFileContext;
use App\Support\Seo\Text;

/** humans.txt: site bölümü (dil, bileşenler); ekip bilgisi elle ek olarak girilir. */
final class HumansGenerator implements TextFileGenerator
{
    public function generate(TextFileContext $context): string
    {
        $site = $context->site;

        return implode("\n", [
            '/* SITE */',
            'Name: '.Text::singleLine($site->name()),
            'URL: '.Text::singleLine($site->url()),
            'Languages: '.implode(', ', array_values(config('locales.supported'))),
            'Components: Laravel, Livewire, Filament, Tailwind CSS, Alpine.js',
            'Last update: '.($context->file->updated_at ?? now())->format('Y/m/d'),
        ]);
    }
}
