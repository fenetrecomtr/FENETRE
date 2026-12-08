<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;

/** `callout` bloğu -> `ui.callout`. Blok türü `tip`, tasarım sisteminde ampul ikonlu `success` çağrı kutusudur. */
final class CalloutMapper extends MarketingMapper
{
    /** Blok türü => [tasarım sistemi türü, ikon]. */
    private const VARIANTS = [
        'info' => ['info', null],
        'warning' => ['warning', null],
        'tip' => ['success', 'light-bulb'],
    ];

    public function key(): string
    {
        return 'callout';
    }

    protected function view(): string
    {
        return 'callout';
    }

    protected function viewData(array $data, SiteContext $context, int $index): ?array
    {
        $body = $this->text($data, 'body');

        if ($body === '') {
            return null;
        }

        [$variant, $icon] = self::VARIANTS[$this->text($data, 'variant')] ?? ['default', null];

        return [
            'body' => $body,
            'title' => $this->text($data, 'title'),
            'variant' => $variant,
            'icon' => $icon,
        ];
    }
}
