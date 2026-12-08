<?php

namespace App\Http\Controllers\Api\License;

use App\Http\Resources\License\LicenseAnswerResource;
use App\Services\Licensing\Release\Http\UpdateRequest;
use App\Services\Licensing\Release\UpdateAnswerService;
use App\Services\Licensing\RequestContext;

/** `POST update/check`: kurulu sürümden yeni, uygun bir sürüm olup olmadığını (sürüm, SHA-256, boyut) imzalı bildirir. */
final class UpdateCheckController extends UpdateApiController
{
    public function __invoke(UpdateRequest $request, UpdateAnswerService $updates): LicenseAnswerResource
    {
        return $this->respondWithRelease($request, fn (RequestContext $context) => $updates->check(
            $request->validated('key'),
            $request->validated('domain'),
            $request->validated('version'),
            $context,
        ));
    }
}
