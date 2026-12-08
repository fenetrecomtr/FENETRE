<?php

namespace App\Services\Licensing\Exceptions;

/**
 * Etkin ya da okunabilir imza anahtarı yok. Sistem fail-closed çalışır: imzasız başarı cevabı ASLA dönmez,
 * istemciye 503 verilir (istemci bunu "sunucuya ulaşılamadı" sayar ve son iyi cevabıyla devam eder).
 */
final class SigningUnavailable extends LicenseApiException
{
    // Oluşturma: `SigningUnavailable::signingUnavailable()`.
}
