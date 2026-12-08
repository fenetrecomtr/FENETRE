<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Site\Rendering\Sections\Marketing\Support\BlockMedia;
use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;

/** `testimonial` bloğu -> `testimonial-stack` (tek kartlı). Avatar yoksa tasarım sistemi adın baş harflerini çizer. */
final class TestimonialMapper extends MarketingMapper
{
    public function __construct(private readonly BlockMedia $media) {}

    public function key(): string
    {
        return 'testimonial';
    }

    protected function view(): string
    {
        return 'testimonial';
    }

    protected function viewData(array $data, SiteContext $context, int $index): ?array
    {
        $quote = $this->text($data, 'quote');
        $name = $this->text($data, 'author_name');

        if ($quote === '' || $name === '') {
            return null;
        }

        return [
            'heading' => $this->line('testimonial_heading', $context),
            'item' => [
                'quote' => $quote,
                'name' => $name,
                'role' => $this->text($data, 'author_title'),
                'avatar' => $this->media->one($data['avatar'] ?? null, $context->locale)['src'] ?? null,
            ],
        ];
    }
}
