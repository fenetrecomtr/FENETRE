<?php

namespace App\Services\Billing\Tax;

use App\Contracts\Billing\TaxIdVerifier;
use App\Enums\Billing\TaxIdStatus;
use App\Enums\Billing\TaxIdType;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Vergi numarası doğrulayıcı: Türkiye VKN/TCKN için yerel algoritma (ağ yok), AB KDV numarası için VIES sorgusu.
 * VIES erişilemezse sonuç `unavailable` olur; karar katmanı bu durumda vergisiz belge kesmez (satışı bekletir).
 */
final class TaxIdValidator implements TaxIdVerifier
{
    public function verify(TaxIdType $type, string $taxId, string $countryCode): TaxIdVerification
    {
        $normalized = strtoupper(preg_replace('/[\s.\-]+/', '', $taxId) ?? $taxId);

        $status = match ($type) {
            TaxIdType::TrVkn => $this->localResult($this->isValidVkn($normalized)),
            TaxIdType::TrTckn => $this->localResult($this->isValidTckn($normalized)),
            TaxIdType::EuVat => $this->verifyVies($normalized, strtoupper($countryCode)),
            TaxIdType::Other, TaxIdType::None => TaxIdStatus::Unchecked,
        };

        return new TaxIdVerification($status, $normalized);
    }

    /** 10 haneli vergi kimlik numarası (VKN) sağlama algoritması. */
    public function isValidVkn(string $number): bool
    {
        if (! preg_match('/^\d{10}$/', $number)) {
            return false;
        }

        $digits = array_map('intval', str_split($number));
        $sum = 0;

        for ($i = 0; $i < 9; $i++) {
            $partial = ($digits[$i] + (9 - $i)) % 10;
            $weighted = ($partial * (2 ** (9 - $i))) % 9;

            if ($partial !== 0 && $weighted === 0) {
                $weighted = 9;
            }

            $sum += $weighted;
        }

        return (10 - ($sum % 10)) % 10 === $digits[9];
    }

    /** 11 haneli T.C. kimlik numarası (TCKN) sağlama algoritması. */
    public function isValidTckn(string $number): bool
    {
        if (! preg_match('/^[1-9]\d{10}$/', $number)) {
            return false;
        }

        $d = array_map('intval', str_split($number));
        $tenth = (($d[0] + $d[2] + $d[4] + $d[6] + $d[8]) * 7 - ($d[1] + $d[3] + $d[5] + $d[7])) % 10;
        $eleventh = array_sum(array_slice($d, 0, 10)) % 10;

        return $tenth === $d[9] && $eleventh === $d[10];
    }

    private function localResult(bool $valid): TaxIdStatus
    {
        return $valid ? TaxIdStatus::Valid : TaxIdStatus::Invalid;
    }

    /** AB KDV numarasını VIES REST arayüzünden sorgular; biçim hatası ağa çıkmadan geçersiz sayılır. */
    private function verifyVies(string $taxId, string $countryCode): TaxIdStatus
    {
        // VIES Yunanistan için ISO "GR" yerine KDV öneki "EL" kullanır.
        $prefixes = $countryCode === 'GR' ? ['GR', 'EL'] : [$countryCode];
        $number = $taxId;

        foreach ($prefixes as $prefix) {
            if (str_starts_with($taxId, $prefix)) {
                $number = substr($taxId, strlen($prefix));
            }
        }

        $countryCode = $countryCode === 'GR' ? 'EL' : $countryCode;

        if (! preg_match('/^[A-Z]{2}$/', $countryCode) || ! preg_match('/^[0-9A-Z+*.]{2,12}$/', $number)) {
            return TaxIdStatus::Invalid;
        }

        try {
            $response = Http::timeout((int) config('billing.tax.vies_timeout_seconds'))
                ->acceptJson()
                ->get(sprintf('%s/%s/vat/%s', rtrim((string) config('billing.tax.vies_url'), '/'), $countryCode, $number));
        } catch (ConnectionException) {
            return TaxIdStatus::Unavailable;
        }

        if (! $response->successful()) {
            return TaxIdStatus::Unavailable;
        }

        $userError = (string) $response->json('userError', 'VALID');

        if (in_array($userError, ['MS_UNAVAILABLE', 'MS_MAX_CONCURRENT_REQ', 'GLOBAL_MAX_CONCURRENT_REQ', 'SERVICE_UNAVAILABLE', 'TIMEOUT'], true)) {
            return TaxIdStatus::Unavailable;
        }

        return $response->json('isValid') === true ? TaxIdStatus::Valid : TaxIdStatus::Invalid;
    }
}
