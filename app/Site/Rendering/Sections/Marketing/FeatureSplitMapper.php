<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Site\Rendering\Sections\Marketing\Support\BlockMedia;
use App\Site\Rendering\Sections\Marketing\Support\ButtonRows;
use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;

/**
 * `feature_split` bloğu: metin + görsel bölümü (tasarım sisteminde yeni kompozisyon, `ui-section-feature-split`).
 *
 * Görselin tarafı editörün `image_position` seçimidir (varsayılan sağ). Görsel yoksa madde işaretleri metnin yanında
 * ayrı bir yüzeye taşınır; bölüm boş bir görsel çerçevesi çizmez.
 */
final class FeatureSplitMapper extends MarketingMapper
{
    public function __construct(
        private readonly BlockMedia $media,
        private readonly ButtonRows $buttons,
    ) {}

    public function key(): string
    {
        return 'feature_split';
    }

    protected function view(): string
    {
        return 'feature-split';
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

        $bullets = $this->lines(['bullets' => (array) ($data['bullets'] ?? [])], 'bullets');

        $action = $this->buttons->action($this->text($data, 'cta_label'), $data['cta_url'] ?? null, 'primary', $context->locale);

        return [
            'title' => $title,
            'text' => $this->text($data, 'text'),
            'bullets' => $bullets,
            'image' => $image,
            'position' => ($data['image_position'] ?? 'right') === 'left' ? 'left' : 'right',
            'actions' => $action === null ? [] : [$action],
        ];
    }
}
