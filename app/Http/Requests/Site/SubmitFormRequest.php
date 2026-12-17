<?php

namespace App\Http\Requests\Site;

use App\Enums\Cms\FormKey;
use App\Services\Comms\Sms\PhoneNormalizer;
use App\Site\Forms\FormCaptcha;
use App\Site\Forms\FormFailureResponder;
use App\Site\Forms\FormToken;
use App\Site\Forms\TokenVerdict;
use App\Support\ValidationErrors;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Genel site formu (iletişim/demo) gönderimi. Alan doğrulaması + oturumsuz belirteç denetimi burada yapılır;
 * hata durumunda form, girilen değerlerle ve hata iletileriyle aynı sayfada yeniden çizilir (oturum/flash yok;
 * bkz. `FormFailureResponder`). Belirteç hatası `form_token`, bot doğrulaması hatası `captcha` anahtarıyla bildirilir.
 */
final class SubmitFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Rotadaki form türü (rota yalnız tanımlı türleri eşler). */
    public function formKey(): FormKey
    {
        return FormKey::from((string) $this->route('form'));
    }

    /** Gizli tuzak alanı dolduruldu mu? (İnsan göremez; dolduran bottur.) */
    public function honeypotTripped(): bool
    {
        return filled($this->input(FormToken::HONEYPOT));
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            // Telefon alanı panelden kapatılabilir: kapalıyken form onu hiç göndermez, bu yüzden yalnız gönderilmişse zorunludur.
            'phone' => [Rule::requiredIf(fn (): bool => $this->has('phone')), 'nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:190'],
            'subject' => ['nullable', 'string', 'max:190'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'consent' => ['accepted'],
            'return_to' => ['nullable', 'string', 'max:200'],
            // Belirteç yoksa (JS kapalı ilk gönderim) alan hatası değil, belirteç denetimi karar verir: `after()`.
            'form_token' => ['nullable', 'string', 'max:300'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => __('site_ui.forms.validation.required'),
            'email' => __('site_ui.forms.validation.email'),
            'max' => __('site_ui.forms.validation.max'),
            'min' => __('site_ui.forms.validation.min'),
            'accepted' => __('site_ui.forms.validation.accepted'),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return array_map(fn (string $field): string => __("site_ui.forms.fields.{$field}"), [
            'name' => 'name', 'email' => 'email', 'phone' => 'phone', 'company' => 'company',
            'subject' => 'subject', 'message' => 'message', 'consent' => 'consent',
        ]);
    }

    /** Baştaki/sondaki boşluklar ve denetim karakterleri temizlenir. */
    protected function prepareForValidation(): void
    {
        $clean = [];

        foreach (['name', 'email', 'phone', 'company', 'subject', 'message'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $clean[$field] = trim((string) preg_replace('/[^\P{Cc}\n\t]/u', '', $value));
            }
        }

        $this->merge($clean);
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $phone = $this->input('phone');

                if (filled($phone) && PhoneNormalizer::make()->toE164((string) $phone) === null) {
                    $validator->errors()->add('phone', __('site_ui.forms.validation.phone'));
                }

                $captcha = app(FormCaptcha::class);
                $verdict = app(FormToken::class)->check(
                    (string) $this->input('form_token'),
                    $this->formKey(),
                    (string) $this->route('siteLocale'),
                );

                if ($verdict !== TokenVerdict::Valid) {
                    $validator->errors()->add('form_token', __('site_ui.forms.errors.token'));
                } elseif (! $captcha->passes($this)) {
                    $validator->errors()->add('captcha', __('site_ui.forms.errors.captcha'));
                }
            },
        ];
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        throw new HttpResponseException(app(FormFailureResponder::class)->respond($this, $this->formKey(), ValidationErrors::fields($validator->errors())));
    }
}
