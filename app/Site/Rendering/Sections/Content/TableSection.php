<?php

namespace App\Site\Rendering\Sections\Content;

use App\Site\Rendering\Sections\Content\Support\ContentMapper;
use App\Site\Rendering\SiteContext;

/**
 * `table` bloğu -> `ui.table` (yatay kaydırılabilir, başlık satırı `<th scope="col">`, isteğe bağlı `<caption>`).
 * Sütun sayısını başlık belirler: kısa satırlar boş hücreyle tamamlanır, fazla hücreler basılmaz.
 */
final class TableSection extends ContentMapper
{
    public function key(): string
    {
        return 'table';
    }

    protected function view(): string
    {
        return 'table';
    }

    protected function viewData(array $data, SiteContext $context): ?array
    {
        $header = array_values(array_map(fn (mixed $cell): string => trim((string) $cell), (array) ($data['header'] ?? [])));

        if ($header === []) {
            return null;
        }

        $columns = count($header);
        $rows = [];

        foreach ((array) ($data['rows'] ?? []) as $row) {
            $cells = array_values(array_map(fn (mixed $cell): string => trim((string) $cell), (array) ($row['cells'] ?? [])));
            $rows[] = array_slice(array_pad($cells, $columns, ''), 0, $columns);
        }

        return [
            'caption' => $this->text($data, 'caption'),
            'header' => $header,
            'rows' => $rows,
        ];
    }
}
