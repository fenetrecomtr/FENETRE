<?php

namespace App\Http\Controllers\Billing\Requests;

use App\Services\Support\Portal\Forms\ReplySubmission;
use Illuminate\Foundation\Http\FormRequest;

/** Müşteri alanından talebe yanıt: ileti ve ekler (kurallar genel destek portalıyla aynı `ReplySubmission`'dadır). */
final class PortalSupportReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return app(ReplySubmission::class)->rules();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return app(ReplySubmission::class)->attributes();
    }
}
