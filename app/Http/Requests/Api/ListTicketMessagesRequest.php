<?php

namespace App\Http\Requests\Api;

/** Talep iletileri listesi: yalnız ortak sayfalama/alan kuralları. */
class ListTicketMessagesRequest extends ListRequest
{
    protected function filterRules(): array
    {
        return [];
    }
}
