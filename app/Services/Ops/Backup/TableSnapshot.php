<?php

namespace App\Services\Ops\Backup;

use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Veritabanındaki her temel tablonun satır sayısı. Yedek alınırken (öncesi ve sonrası) ve geri yükleme
 * doğrulamasında (geri yüklenen veritabanı) aynı yöntemle ölçülür; böylece karşılaştırma elmayla elmadır.
 */
final class TableSnapshot
{
    /** @return array<string, int> Tablo adı => satır sayısı (ada göre sıralı) */
    public function counts(string $connection, ?string $database = null): array
    {
        $db = DB::connection($connection);
        $schema = $database ?? (string) $db->getDatabaseName();

        $names = array_map(
            fn (stdClass $row): string => (string) $row->name,
            $db->select('SELECT table_name AS name FROM information_schema.tables WHERE table_schema = ? AND table_type = ? ORDER BY table_name', [$schema, 'BASE TABLE']),
        );

        $counts = [];

        foreach ($names as $name) {
            $counts[$name] = (int) $db->selectOne(sprintf('SELECT COUNT(*) AS total FROM `%s`.`%s`', $this->escape($schema), $this->escape($name)))->total;
        }

        return $counts;
    }

    private function escape(string $identifier): string
    {
        return str_replace('`', '``', $identifier);
    }
}
