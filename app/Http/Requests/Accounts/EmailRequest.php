<?php

namespace App\Http\Requests\Accounts;

/** Yalnız e-posta isteyen formlar (parola bağlantısı, doğrulamayı yeniden gönderme). */
final class EmailRequest extends AccountRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:254'],
        ];
    }
}
