<?php

namespace App\Http\Requests\Accounts;

/** Doğrulama onayı; oturum açmamış ziyaretçi parolasını da verir. */
final class VerifyEmailRequest extends AccountRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'password' => ['nullable', 'string', 'max:255'],
        ];
    }
}
