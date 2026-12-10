<?php

namespace App\Support\Database;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Grammar;

/**
 * Ham SQL parçası: yer tutucu (`%s`) yerlerine sütun adları sorgunun grammar'ı ile sarılarak yazılır.
 *
 * Tablo öneki açık olsa da kapalı olsa da nitelikli adlar doğru üretilir; değerler bağlama (`?`) ile geçer, ifadeye
 * yalnız tanımlayıcılar girer. Böylece dinamik ham SQL, kullanıcı girdisi taşımayan tek bir noktada toplanır.
 */
final readonly class WrappedSql implements Expression
{
    /**
     * @param  string  $template  `%s` yer tutucuları içeren SQL parçası; yer tutucu sayısı `$identifiers` kadardır.
     * @param  list<string>  $identifiers  Sırayla yer tutuculara yazılacak sütun adları (`tablo.sütun`, JSON yolu `sütun->anahtar`).
     */
    public function __construct(private string $template, private array $identifiers) {}

    public function getValue(Grammar $grammar): string
    {
        return vsprintf($this->template, array_map($grammar->wrap(...), $this->identifiers));
    }
}
