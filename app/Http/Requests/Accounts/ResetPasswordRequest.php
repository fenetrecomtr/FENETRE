<?php

namespace App\Http\Requests\Accounts;

use Illuminate\Validation\Rules\Password;

/** Yeni parola formu. */
final class ResetPasswordRequest extends AccountRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::defaults()],
        ];
    }
}
