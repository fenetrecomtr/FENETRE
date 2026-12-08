<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;

/** `stats` bloğu -> `metrics-ledger`: değer ve etiketten oluşan, gerçek tablo olan gösterge defteri. */
final class StatsMapper extends MarketingMapper
{
    public function key(): string
    {
        return 'stats';
    }

    protected function view(): string
    {
        return 'stats';
    }

    protected function viewData(array $data, SiteContext $context, int $index): ?array
    {
        $rows = [];

        foreach ($this->rows($data, 'items') as $row) {
            $value = $this->text($row, 'value');
            $label = $this->text($row, 'label');

            if ($value !== '' && $label !== '') {
                $rows[] = array_filter(
                    ['label' => $label, 'value' => $value, 'unit' => $this->text($row, 'unit'), 'note' => $this->text($row, 'note')],
                    static fn (string $part): bool => $part !== '',
                );
            }
        }

        if ($rows === []) {
            return null;
        }

        return [
            'heading' => $this->text($data, 'title') ?: $this->line('stats_heading', $context),
            'rows' => $rows,
            'total' => $this->total($data),
        ];
    }

    /**
     * Toplam satırı yalnız etiketi ve değeri doluysa basılır.
     *
     * @param  array<string, mixed>  $data
     * @return array{label: string, value: string, unit: string, note: string}|null
     */
    private function total(array $data): ?array
    {
        $label = $this->text($data, 'total_label');
        $value = $this->text($data, 'total_value');

        return $label === '' || $value === ''
            ? null
            : ['label' => $label, 'value' => $value, 'unit' => $this->text($data, 'total_unit'), 'note' => $this->text($data, 'total_note')];
    }
}
