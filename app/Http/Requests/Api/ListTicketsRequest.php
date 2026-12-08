<?php

namespace App\Http\Requests\Api;

use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use Illuminate\Validation\Rule;

class ListTicketsRequest extends ListRequest
{
    protected function filterRules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(TicketStatus::class)],
            'priority' => ['sometimes', Rule::enum(TicketPriority::class)],
            'customer' => ['sometimes', 'string', 'size:26'],
        ];
    }
}
