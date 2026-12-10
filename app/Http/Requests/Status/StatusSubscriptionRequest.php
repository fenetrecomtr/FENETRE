<?php

namespace App\Http\Requests\Status;

use App\Http\Controllers\Status\StatusPageController;
use App\Services\Monitoring\Status\Page\StatusPageRenderer;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Durum sayfası e-posta abonelik isteği. Doğrulama hatasında JSON/oturum hatası yerine sayfanın kendi "hata" bilgi
 * sayfası (422) basılır; böylece genel yüzeyle aynı görünümde kalır ve alan ayrıntısı sızdırılmaz.
 */
final class StatusSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:190', 'email:rfc'],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(
            app(StatusPageRenderer::class)->private($this, StatusPageController::notice('error', 422)),
        );
    }
}
