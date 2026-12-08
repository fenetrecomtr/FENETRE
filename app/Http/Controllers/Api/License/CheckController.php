<?php

namespace App\Http\Controllers\Api\License;

use App\Http\Requests\License\CheckRequest;
use App\Http\Resources\License\LicenseAnswerResource;
use App\Services\Licensing\LicenseAnswerService;
use App\Services\Licensing\RequestContext;

/** `POST check`: bağlamadan, lisansın ve alan adı bağının imzalı durumunu döndürür. */
final class CheckController extends LicenseApiController
{
    public function __invoke(CheckRequest $request, LicenseAnswerService $answers): LicenseAnswerResource
    {
        return $this->respond($request, fn (RequestContext $context) => $answers->check(
            $request->validated('key'),
            $request->validated('domain'),
            $context,
        ));
    }
}
