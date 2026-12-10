<?php

namespace App\Http\Requests\Accounts;

use Illuminate\Validation\Rules\Password;

/** Kayıt formu. Yalnız burada listelenen alanlar okunur; rol ya da yetki alanı yoktur. */
final class RegisterRequest extends AccountRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', 'not_regex:/[\x00-\x1F\x7F]/'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::defaults()],
        ];
    }
}
