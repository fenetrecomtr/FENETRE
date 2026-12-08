<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Api\PersonalAccessToken;
use App\Services\Api\ApiOperation;
use App\Services\Api\ApiScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Çağıran jetonun kimliği: sahip, etkin kapsamlar (jeton kapsamı ∩ sahibin güncel izni) ve bitiş. */
class MeController extends Controller
{
    #[ApiOperation(summary: 'Describe the calling token and its effective scopes.', tag: 'meta', scope: ApiScope::Access)]
    public function __invoke(Request $request): JsonResponse
    {
        $token = $request->attributes->get('api_token');
        abort_unless($token instanceof PersonalAccessToken, 401);

        return response()->json(['data' => [
            'owner' => ['id' => $token->tokenable->public_id, 'name' => $token->tokenable->name],
            'token' => ['name' => $token->name, 'expires_at' => $token->expires_at?->toIso8601String()],
            'scopes' => $token->effectiveScopes(),
        ]]);
    }
}
