<?php

namespace App\Http\Requests\Support\Erp;

use App\Services\Licensing\DomainName;
use App\Services\Support\Erp\Exceptions\SupportErpException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * ERP destek isteklerinin ortak doğrulaması: kimlik alanları (`key`, `domain`) lisans API'siyle aynı sınırları taşır.
 * Yetki, lisans bağlamı doğrulamasında (`LicenseContextGateway`) verilir; bu sınıf yalnız biçimi denetler.
 * Yalnız JSON gövde okunur; sorgu dizesi değerleri yok sayılır.
 */
abstract class ErpRequest extends FormRequest
{
    private const KEY_MAX_LENGTH = 512;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return $this->json()->all();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:'.self::KEY_MAX_LENGTH],
            'domain' => ['required', 'string', 'max:'.DomainName::MAX_LENGTH, 'regex:'.DomainName::PATTERN],
        ];
    }

    /** Hata cevabı yalnız başarısız alan adlarını taşır (girilen değer ve anahtar asla yansıtılmaz). */
    protected function failedValidation(Validator $validator): never
    {
        throw SupportErpException::validationFailed(array_keys($validator->errors()->toArray()));
    }
}
