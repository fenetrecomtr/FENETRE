<?php

namespace App\Http\Requests\Support\Erp;

use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketType;
use App\Services\Support\Erp\ErpTicketInput;
use Illuminate\Validation\Rule;

/** `POST tickets`: ERP kurulumundan yeni destek talebi. */
final class OpenTicketRequest extends ErpRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:10000'],
            'contact_name' => ['required', 'string', 'max:150'],
            'contact_email' => ['required', 'string', 'email:rfc', 'max:190'],
            'priority' => ['sometimes', 'nullable', Rule::enum(TicketPriority::class)],
            'type' => ['sometimes', 'nullable', Rule::enum(TicketType::class)],
            'locale' => ['sometimes', 'nullable', Rule::in(array_keys((array) config('locales.supported')))],
            'erp_version' => ['sometimes', 'nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9._+-]+$/D'],
            'diagnostics' => ['sometimes', 'nullable', 'array'],
            'idempotency_key' => ['sometimes', 'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/D'],
        ];
    }

    public function toInput(): ErpTicketInput
    {
        $data = $this->validated();

        return new ErpTicketInput(
            subject: trim($data['subject']),
            message: $data['message'],
            contactName: trim($data['contact_name']),
            contactEmail: strtolower(trim($data['contact_email'])),
            priority: $data['priority'] ?? TicketPriority::Normal->value,
            type: $data['type'] ?? TicketType::Question->value,
            locale: $data['locale'] ?? null,
            erpVersion: $data['erp_version'] ?? null,
            diagnostics: $data['diagnostics'] ?? [],
            idempotencyKey: $data['idempotency_key'] ?? null,
        );
    }
}
