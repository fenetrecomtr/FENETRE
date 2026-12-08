<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SiteLinks;

/** `case_studies` bloğu -> `case-study-strip`. Boş alanın anahtarı yazılmaz; bileşen o parçayı basmaz. */
final class CaseStudiesMapper extends MarketingMapper
{
    public function __construct(private readonly SiteLinks $links) {}

    public function key(): string
    {
        return 'case_studies';
    }

    protected function view(): string
    {
        return 'case-studies';
    }

    protected function viewData(array $data, SiteContext $context, int $index): ?array
    {
        $cases = [];

        foreach ($this->rows($data, 'items') as $row) {
            if ($this->text($row, 'title') === '') {
                continue;
            }

            $case = [];

            foreach (['title', 'client', 'tag', 'period', 'metric', 'metric_label', 'summary'] as $field) {
                $case[$field] = $this->text($row, $field);
            }

            $case['href'] = (string) $this->links->href($this->text($row, 'url') ?: null, $context->locale);

            $cases[] = array_filter($case, static fn (string $value): bool => $value !== '');
        }

        if ($cases === []) {
            return null;
        }

        $label = $this->text($data, 'cta_label');
        $href = $this->links->href($this->text($data, 'cta_url') ?: null, $context->locale);

        return [
            'heading' => $this->text($data, 'title') ?: $this->line('case_studies_heading', $context),
            'description' => $this->text($data, 'description'),
            'cases' => $cases,
            'link' => $label === '' || blank($href) ? null : ['label' => $label, 'href' => $href],
        ];
    }
}
