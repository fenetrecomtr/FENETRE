<?php

/*
| Mimari kurallar: sağlık ve uptime hesabında float yok, raw SQL'de literal tablo adı yok, kodda marka yok.
*/

/** @return list<string> */
function monitoringSourceFiles(): array
{
    $roots = [
        app_path('Services/Monitoring'),
        app_path('Support/Monitoring'),
        app_path('Enums/Monitoring'),
        app_path('Models/Monitoring'),
    ];

    $files = [];

    foreach ($roots as $root) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
    }

    return $files;
}

it('uses no floating point types in the monitoring code', function (): void {
    foreach (monitoringSourceFiles() as $file) {
        $code = file_get_contents($file);

        expect(preg_match('/\bfloat\b|\(float\)|\(double\)|\bfloatval\b/i', $code))->toBe(0, "{$file} uses float");
    }
});

it('writes no literal table names in raw SQL', function (): void {
    foreach (monitoringSourceFiles() as $file) {
        $code = file_get_contents($file);

        expect(preg_match('/(FROM|JOIN|INTO|UPDATE)\s+[`"]?monitoring_/i', $code))->toBe(0, "{$file} has a literal table name in SQL");
    }
});

it('keeps the monitoring code free of brand or domain literals and emoji', function (): void {
    foreach (monitoringSourceFiles() as $file) {
        $code = file_get_contents($file);

        expect(preg_match('/https?:\/\/(?!(www\.)?(example\.(com|org|net))\b)/i', $code))->toBe(0, "{$file} has a hardcoded URL")
            ->and(preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $code))->toBe(0, "{$file} has an emoji");
    }
});
