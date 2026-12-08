<?php

namespace App\Site\Catalog\Data;

/**
 * Karşılaştırma matrisi: plan sütunları ve gruplanmış özellik satırları.
 * Hücre değeri `true` (dahil), `false` (dahil değil) ya da dilindeki metindir; sırası `$plans` sırasıdır.
 */
final readonly class CompareMatrix
{
    /**
     * @param  list<PlanOffer>  $plans
     * @param  list<array{title: string, rows: list<array{label: string, hint: ?string, values: list<bool|string>}>}>  $groups
     */
    public function __construct(
        public array $plans,
        public array $groups,
    ) {}
}
