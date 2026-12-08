<?php

namespace App\Http\Controllers\Api\License;

use App\Http\Resources\License\LicenseAnswerResource;
use App\Services\Licensing\Release\Http\UpdateRequest;
use App\Services\Licensing\Release\UpdateAnswerService;
use App\Services\Licensing\RequestContext;

/** `POST update/download`: sürüm bilgisine ek olarak kısa ömürlü, imzalı ve kullanım sınırlı paket bağlantısı döndürür. */
final class UpdateDownloadController extends UpdateApiController
{
    public function __invoke(UpdateRequest $request, UpdateAnswerService $updates): LicenseAnswerResource
    {
        return $this->respondWithRelease($request, fn (RequestContext $context) => $updates->download(
            $request->validated('key'),
            $request->validated('domain'),
            $request->validated('version'),
            $context,
        ));
    }
}
