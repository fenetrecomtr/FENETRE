<?php

namespace App\Http\Requests\License;

use App\Services\Licensing\DomainName;
use App\Services\Licensing\Exceptions\LicenseApiException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Lisans API isteklerinin ortak doğrulaması (ERP istemcisinin ön kontrolleriyle aynı sınırlar).
 * Doğrulama HAM gövde üzerinde yapılır: anahtar ve alan adı kırpılmadan/dönüştürülmeden olduğu gibi işlenir,
 * çünkü istemci `key_hash` değerini ham dizeden hesaplar. Hata ayrıntısı döndürülmez (anahtar biçimi sızmaz).
 */
abstract class LicenseApiRequest extends FormRequest
{
    /** Anahtar için üst sınır (istemci ön kontrolüyle aynı). */
    private const KEY_MAX_LENGTH = 512;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        $decoded = json_decode($this->getContent(), true);

        return is_array($decoded) ? $decoded : [];
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:'.self::KEY_MAX_LENGTH],
            'domain' => ['required', 'string', 'max:'.DomainName::MAX_LENGTH, 'regex:'.DomainName::PATTERN, DomainName::bindableRule()],
            'nonce' => ['sometimes', 'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/D'],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw LicenseApiException::validationFailed();
    }
}
