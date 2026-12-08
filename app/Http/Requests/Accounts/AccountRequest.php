<?php

namespace App\Http\Requests\Accounts;

use App\Site\Forms\FormToken;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Hesap formlarının ortak tabanı. Hatalı gönderim formun kendi adresine (sonda `/`, sorgusuyla) döner; yönlendirme
 * `Referer` başlığına dayanmaz (hesap sayfaları `no-referrer` gönderir). Parolalar oturuma geri yazılmaz.
 */
abstract class AccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** İnsanın görmediği alan doldurulmuş mu? */
    public function isBot(): bool
    {
        return filled($this->input(FormToken::HONEYPOT));
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => __('accounts.fields.name'),
            'email' => __('accounts.fields.email'),
            'password' => __('accounts.fields.password'),
            'code' => __('accounts.fields.code'),
            'recovery_code' => __('accounts.fields.recovery_code'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        $query = $this->getQueryString();

        return rtrim($this->url(), '/').'/'.($query === null ? '' : '?'.$query);
    }
}
