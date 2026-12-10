<?php

namespace App\Services\Support\Erp;

/**
 * ERP `diagnostics` nesnesini beyaz listeyle süzer: yalnız bilinen alanlar, kısaltılmış, denetim karakterlerinden arınmış.
 * Bilinmeyen anahtarlar sessizce atılır; boyut sınırı aşılırsa tanılama hiç kabul edilmez.
 */
class DiagnosticsFilter
{
    /** Alan => en çok uzunluk. */
    private const SCALARS = ['php_version' => 32, 'db_version' => 64, 'last_error_code' => 64];

    private const MAX_MODULES = 100;

    private const MODULE_LENGTH = 64;

    /**
     * @param  array<string, mixed>  $diagnostics
     * @return array<string, string|list<string>>
     */
    public function filter(array $diagnostics): array
    {
        if (strlen((string) json_encode($diagnostics)) > (int) config('support.erp.max_diagnostics_bytes')) {
            return [];
        }

        $clean = [];

        foreach (self::SCALARS as $field => $length) {
            if (isset($diagnostics[$field]) && is_scalar($diagnostics[$field])) {
                $clean[$field] = $this->text((string) $diagnostics[$field], $length);
            }
        }

        if (isset($diagnostics['enabled_modules']) && is_array($diagnostics['enabled_modules'])) {
            $clean['enabled_modules'] = array_values(collect($diagnostics['enabled_modules'])
                ->filter(fn (mixed $module): bool => is_scalar($module))
                ->map(fn (mixed $module): string => $this->text((string) $module, self::MODULE_LENGTH))
                ->filter()->take(self::MAX_MODULES)->all());
        }

        return array_filter($clean, fn (string|array $value): bool => $value !== '' && $value !== []);
    }

    private function text(string $value, int $length): string
    {
        return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? ''), 0, $length);
    }
}
