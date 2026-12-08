<?php

namespace App\Http\Middleware;

use App\Models\Api\PersonalAccessToken;
use App\Services\Api\Problem;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rota için gereken kapsamı denetler: `ApiRequireScope::class.':customers:read'`.
 * Kapsam jetonda yoksa ya da sahibinin rol izni artık vermiyorsa 403 döner.
 */
class ApiRequireScope
{
    public function handle(Request $request, Closure $next, string $scope): Response
    {
        $token = $request->attributes->get(ApiAuthenticate::TOKEN_ATTRIBUTE);

        if (! $token instanceof PersonalAccessToken || ! $token->can($scope)) {
            return Problem::response(403, 'insufficient_scope', __('api.problems.insufficient_scope.detail_with_scope', ['scope' => $scope]), ['required_scope' => $scope]);
        }

        return $next($request);
    }
}
