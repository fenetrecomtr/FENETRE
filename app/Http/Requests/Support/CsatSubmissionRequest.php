<?php

namespace App\Http\Requests\Support;

use App\Services\Support\Portal\CsatService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Memnuniyet anketi gönderimi. Ret her zaman jetonlu anket sayfasına döner (yönlendiren başlığa güvenilmez; sayfa
 * `no-referrer` gönderir) ve iletiler ham alan adı taşımaz.
 */
final class CsatSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:'.CsatService::COMMENT_MAX_LENGTH],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $choose = __('site_support_status.support.csat.choose_rating');

        return ['rating.required' => $choose, 'rating.integer' => $choose, 'rating.between' => $choose];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['comment' => __('site_support_status.support.csat.comment')];
    }

    protected function getRedirectUrl(): string
    {
        return route('support.portal.csat', ['token' => (string) $this->route('token')]);
    }
}
