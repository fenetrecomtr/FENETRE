<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Site\Rendering\Sections\Marketing\Support\BlockMedia;
use App\Site\Rendering\Sections\Marketing\Support\ButtonRows;
use App\Site\Rendering\Sections\Marketing\Support\EntryHeading;
use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;

/**
 * `hero` bloğu: görsel varsa ürün sahneli `hero-product`, görselsiz ise tipografik `hero-manifesto`.
 * Başlık, sayfanın ilk bloğu olduğunda H1; aşağıda kullanılırsa H2'dir (bkz. `EntryHeading`).
 *
 * `badge` ile `eyebrow` tasarım sisteminde tek üst etiket olarak yan yana yazılır.
 */
final class HeroMapper extends MarketingMapper
{
    public function __construct(
        private readonly BlockMedia $media,
        private readonly ButtonRows $buttons,
    ) {}

    public function key(): string
    {
        return 'hero';
    }

    protected function view(): string
    {
        return 'hero';
    }

    protected function viewData(array $data, SiteContext $context, int $index): ?array
    {
        $title = $this->text($data, 'title');

        if ($title === '') {
            return null;
        }

        $image = $this->media->one($data['image'] ?? null, $context->locale);

        if ($image !== null && $this->text($data, 'image_alt') !== '') {
            $image['alt'] = $this->text($data, 'image_alt');
        }

        return [
            'title' => $title,
            'eyebrow' => collect([$this->text($data, 'badge'), $this->text($data, 'eyebrow')])->filter()->implode(' · '),
            'subtitle' => $this->text($data, 'subtitle'),
            'actions' => $this->buttons->actions($data['buttons'] ?? null, $context->locale),
            'image' => $image,
            'clauses' => $this->lines($data, 'clauses'),
            'meta' => $this->pairs($data),
            'notes' => $this->notes($data),
            'caption' => $this->text($data, 'caption'),
            'headingTag' => EntryHeading::tag($context),
        ];
    }

    /**
     * Künye satırları; etiketi ya da değeri boş satır atılır.
     *
     * @param  array<string, mixed>  $data
     * @return list<array{label: string, value: string}>
     */
    private function pairs(array $data): array
    {
        $pairs = [];

        foreach ($this->rows($data, 'meta') as $row) {
            $label = $this->text($row, 'label');
            $value = $this->text($row, 'value');

            if ($label !== '' && $value !== '') {
                $pairs[] = ['label' => $label, 'value' => $value];
            }
        }

        return $pairs;
    }

    /**
     * Kenar notları; başlıksız not atılır, boş metin anahtarı yazılmaz.
     *
     * @param  array<string, mixed>  $data
     * @return list<array{title: string, text?: string}>
     */
    private function notes(array $data): array
    {
        $notes = [];

        foreach ($this->rows($data, 'notes') as $row) {
            $title = $this->text($row, 'title');

            if ($title !== '') {
                $notes[] = array_filter(['title' => $title, 'text' => $this->text($row, 'text')], static fn (string $value): bool => $value !== '');
            }
        }

        return $notes;
    }
}
