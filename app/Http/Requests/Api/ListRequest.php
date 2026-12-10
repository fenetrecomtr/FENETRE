<?php

namespace App\Http\Requests\Api;

use App\Services\Api\ApiOptions;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Liste uçlarının ortak sorgu kuralları: imleç sayfalama, sayfa boyutu, `updated_since` süzgeci ve alan seçimi.
 * Yetki kapsam ara katmanında (`ApiRequireScope`) verilir; burada yalnız girdi doğrulanır.
 */
abstract class ListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.ApiOptions::maxPerPage()],
            'cursor' => ['sometimes', 'string', 'max:500'],
            'updated_since' => ['sometimes', 'date'],
            'fields' => ['sometimes', 'string', 'max:300', 'regex:/^[a-z_]+(,[a-z_]+)*$/'],
            ...$this->filterRules(),
        ];
    }

    /**
     * Uca özgü süzgeç kuralları.
     *
     * @return array<string, array<int, mixed>>
     */
    abstract protected function filterRules(): array;

    /** `updated_since` süzgeci: bağıl/dilimli girdi uygulama saat dilimine çevrilir, böylece DATETIME sütunuyla doğru karşılaştırılır. */
    public function updatedSince(): ?CarbonImmutable
    {
        $value = $this->validated('updated_since');

        return is_string($value) ? CarbonImmutable::parse($value)->setTimezone((string) config('app.timezone')) : null;
    }

    /** İstenen sayfa boyutu (yoksa varsayılan). */
    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? ApiOptions::defaultPerPage());
    }
}
