<?php

namespace App\Http\Requests\License;

/** `POST module/request` gövdesi: `key`, `domain`, `module` (ERP modül anahtarı). */
final class ModuleRequestRequest extends LicenseApiRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'module' => ['required', 'string', 'max:64', 'regex:/^[a-z][a-z0-9_]*$/D'],
        ];
    }
}
