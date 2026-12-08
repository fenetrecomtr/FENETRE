<?php

namespace App\Http\Requests\Support\Erp;

/** `POST tickets/{public_id}/messages`: talebin müşteriye görünen iletileri (isteğe bağlı imleç `after`). */
final class MessagesRequest extends ErpRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'after' => ['sometimes', 'nullable', 'string', 'size:26', 'regex:/^[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}$/D'],
        ];
    }
}
