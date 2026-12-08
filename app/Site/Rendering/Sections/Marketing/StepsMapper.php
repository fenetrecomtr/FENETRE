<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;

/** `steps` bloğu -> `process-rail`: numaralı düğümlü dikey ray. Başlıksız bloklarda lang dosyasındaki ortak başlık kullanılır. */
final class StepsMapper extends MarketingMapper
{
    public function key(): string
    {
        return 'steps';
    }

    protected function view(): string
    {
        return 'steps';
    }

    protected function viewData(array $data, SiteContext $context, int $index): ?array
    {
        $steps = [];

        foreach ($this->rows($data, 'items') as $row) {
            $title = $this->text($row, 'title');

            if ($title !== '') {
                $steps[] = ['title' => $title, 'description' => $this->text($row, 'text')];
            }
        }

        if ($steps === []) {
            return null;
        }

        return [
            'heading' => $this->text($data, 'title') ?: $this->line('steps_heading', $context),
            'steps' => $steps,
        ];
    }
}
