<?php

namespace Tests\Contract\Support;

use Symfony\Component\Process\Process;

/**
 * İmzayı `openssl dgst -sha256 -verify` komutuyla, uygulama sürecinin dışında doğrular.
 *
 * PHP `openssl_verify` ile aynı cevabı vermesi gereken ikinci, bağımsız doğrulama yoludur: iki yol ayrışırsa
 * imza biçiminde bir uyumsuzluk vardır. Geçici dosyalar 0600 izinle yazılır ve her durumda silinir.
 */
final class OpenSslCli
{
    public static function available(): bool
    {
        return (new Process(['openssl', 'version']))->run() === 0;
    }

    public static function verify(string $payload, string $rawSignature, string $publicPem): bool
    {
        $files = [];

        foreach ([$payload, $rawSignature, $publicPem] as $content) {
            $path = tempnam(sys_get_temp_dir(), 'contract-');
            chmod($path, 0600);
            file_put_contents($path, $content);
            $files[] = $path;
        }

        try {
            $process = new Process(['openssl', 'dgst', '-sha256', '-verify', $files[2], '-signature', $files[1], $files[0]]);
            $process->run();

            return $process->getExitCode() === 0 && str_contains($process->getOutput(), 'Verified OK');
        } finally {
            array_map(unlink(...), $files);
        }
    }
}
