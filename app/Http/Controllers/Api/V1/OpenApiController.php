<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiOperation;
use App\Services\Api\ApiOptions;
use App\Services\Api\OpenApiBuilder;
use App\Services\Api\Problem;
use Illuminate\Http\JsonResponse;

/** OpenAPI 3.1 belgesi (kimliksiz; `docs_public` kapalıysa yayınlanmaz). */
class OpenApiController extends Controller
{
    #[ApiOperation(summary: 'Download the OpenAPI 3.1 document.', tag: 'meta')]
    public function __invoke(OpenApiBuilder $builder): JsonResponse
    {
        if (! ApiOptions::docsPublic()) {
            return Problem::response(404, 'not_found');
        }

        return response()->json($builder->build(), options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
