<?php

namespace App\Services\Monitoring\Probe;

use Carbon\CarbonImmutable;

/** PHP akış soketiyle TLS el sıkışması yapıp uç sertifikanın geçerlilik bitişini okur. */
final class StreamCertificateReader implements CertificateReader
{
    public function expiresAt(string $host, string $ip, int $timeoutSeconds): ?CarbonImmutable
    {
        $address = (str_contains($ip, ':') ? '['.$ip.']' : $ip).':443';

        $context = stream_context_create(['ssl' => [
            'capture_peer_cert' => true,
            'peer_name' => $host,
            'SNI_enabled' => true,
            'verify_peer' => true,
            'verify_peer_name' => true,
        ]]);

        $socket = @stream_socket_client('ssl://'.$address, $errorCode, $errorMessage, $timeoutSeconds, STREAM_CLIENT_CONNECT, $context);

        if ($socket === false) {
            return null;
        }

        $params = stream_context_get_params($socket);
        fclose($socket);

        $certificate = $params['options']['ssl']['peer_certificate'] ?? null;
        $parsed = $certificate === null ? false : openssl_x509_parse($certificate);

        return is_array($parsed) && isset($parsed['validTo_time_t'])
            ? CarbonImmutable::createFromTimestampUTC((int) $parsed['validTo_time_t'])
            : null;
    }
}
