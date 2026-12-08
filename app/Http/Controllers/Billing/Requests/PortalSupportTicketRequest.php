<?php

namespace App\Http\Controllers\Billing\Requests;

use App\Services\Support\Portal\Forms\AreaTicketSubmission;
use Illuminate\Foundation\Http\FormRequest;

/** Müşteri alanından yeni destek talebi: konu, tür, ileti ve ekler (kurallar `AreaTicketSubmission`'dadır) + çift gönderimi önleyen kimlik. */
final class PortalSupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...app(AreaTicketSubmission::class)->rules(), 'submission' => ['required', 'string', 'size:26']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return app(AreaTicketSubmission::class)->attributes();
    }
}
