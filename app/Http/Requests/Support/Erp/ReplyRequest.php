<?php

namespace App\Http\Requests\Support\Erp;

/** `POST tickets/{public_id}/replies`: talebe müşteri yanıtı. */
final class ReplyRequest extends ErpRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'message' => ['required', 'string', 'max:10000'],
        ];
    }
}
