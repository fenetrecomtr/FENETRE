<?php

namespace App\Http\Controllers\Api\License;

use App\Http\Requests\License\ModuleRequestRequest;
use App\Http\Resources\License\LicenseAnswerResource;
use App\Services\Licensing\LicenseAnswerService;
use App\Services\Licensing\RequestContext;

/** `POST module/request`: modül talebi açar ve (varsa) satın alma adresini imzalı cevapla döndürür. */
final class ModuleRequestController extends LicenseApiController
{
    public function __invoke(ModuleRequestRequest $request, LicenseAnswerService $answers): LicenseAnswerResource
    {
        return $this->respond($request, fn (RequestContext $context) => $answers->moduleRequest(
            $request->validated('key'),
            $request->validated('domain'),
            $request->validated('module'),
            $context,
        ));
    }
}
