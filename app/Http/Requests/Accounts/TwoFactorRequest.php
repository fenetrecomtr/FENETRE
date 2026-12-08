<?php

namespace App\Http\Requests\Accounts;

/** İkinci adım: uygulama kodu ya da kurtarma kodu. */
final class TwoFactorRequest extends AccountRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'required_without:recovery_code', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:100'],
        ];
    }
}
