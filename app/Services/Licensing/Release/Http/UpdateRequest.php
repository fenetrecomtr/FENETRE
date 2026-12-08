<?php

namespace App\Services\Licensing\Release\Http;

use App\Http\Requests\License\LicenseApiRequest;
use App\Services\Licensing\Release\ReleaseVersion;

/** `POST update/check` ve `POST update/download` gövdesi: `key`, `domain`, kurulu sürüm `version` (+ isteğe bağlı `nonce`). */
final class UpdateRequest extends LicenseApiRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'version' => ['required', 'string', 'max:32', 'regex:'.ReleaseVersion::PATTERN],
        ];
    }
}
