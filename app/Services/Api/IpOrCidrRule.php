<?php

namespace App\Services\Api;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Tek bir IP adresi (IPv4/IPv6) ya da geçerli önek uzunluklu CIDR aralığı kabul eder. */
class IpOrCidrRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! $this->valid($value)) {
            $fail('api.tokens.fields.ip_invalid')->translate();
        }
    }

    private function valid(string $value): bool
    {
        [$address, $prefix] = array_pad(explode('/', $value, 2), 2, null);

        $isV6 = filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;

        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        if ($prefix === null) {
            return true;
        }

        return ctype_digit($prefix) && (int) $prefix <= ($isV6 ? 128 : 32);
    }
}
