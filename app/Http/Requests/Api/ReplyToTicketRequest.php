<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Talebe yanıt yazma girdisi: metin ve yanıt sonrası talebin müşteri beklemesine alınıp alınmayacağı. */
class ReplyToTicketRequest extends FormRequest
{
    /** Yanıt gövdesinin en çok karakter sayısı. */
    public const MAX_BODY_LENGTH = 20000;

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
            'body' => ['required', 'string', 'min:1', 'max:'.self::MAX_BODY_LENGTH],
            'await_customer' => ['sometimes', 'boolean'],
        ];
    }
}
