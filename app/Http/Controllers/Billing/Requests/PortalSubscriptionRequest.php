<?php

namespace App\Http\Controllers\Billing\Requests;

use App\Services\Billing\Portal\PortalSubscriptionService;
use Illuminate\Foundation\Http\FormRequest;

/** Müşteri alanı abonelik eylemleri (iptal, devam, plan değişikliği, ödeme yöntemi) için ortak form: hedef abonelik + isteğe bağlı alanlar. */
final class PortalSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'subscription' => ['required', 'string', 'size:26'],
            'plan' => ['nullable', 'string', 'max:64'],
            'confirm' => ['nullable', 'boolean'],
            'expected' => ['nullable', 'string', 'max:32'],
            'note' => ['nullable', 'string', 'max:'.PortalSubscriptionService::NOTE_MAX_LENGTH],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['plan' => __('site_customer_area.fields.plan'), 'note' => __('site_customer_area.subscription.cancel_note')];
    }
}
