<?php

namespace App\Http\Controllers\Api\License;

use App\Http\Requests\License\ActivateRequest;
use App\Http\Resources\License\LicenseAnswerResource;
use App\Services\Licensing\LicenseAnswerService;
use App\Services\Licensing\RequestContext;

/** `POST activate`: lisansı alan adına bağlar ve imzalı lisans durumunu döndürür. */
final class ActivateController extends LicenseApiController
{
    public function __invoke(ActivateRequest $request, LicenseAnswerService $answers): LicenseAnswerResource
    {
        return $this->respond($request, fn (RequestContext $context) => $answers->activate(
            $request->validated('key'),
            $request->validated('domain'),
            $context,
        ));
    }
}
