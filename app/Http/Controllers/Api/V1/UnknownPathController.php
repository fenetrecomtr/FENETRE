<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\Problem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tanımsız v1 yolu: hangi yöntemle gelirse gelsin aynı hata biçimini (RFC 9457), hız sınırını ve günlüğü kullanır.
 * Yol başka bir yöntemle tanımlıysa (örn. `POST /customers`) 404 değil `405` döner ve `Allow` başlığı bildirilir.
 * Sözleşme dışı bir yol belgelenmez (`#[ApiOperation]` yok, yönlendirici yedek rota olarak işaretler).
 */
class UnknownPathController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $allowed = $this->methodsDefinedFor($request);

        if ($allowed === []) {
            return Problem::response(404, 'not_found');
        }

        return Problem::response(405, 'method_not_allowed', headers: ['Allow' => implode(', ', $allowed)]);
    }

    /**
     * Bu yolu (yöntemden bağımsız) karşılayan gerçek rotaların yöntemleri.
     *
     * @return list<string>
     */
    private function methodsDefinedFor(Request $request): array
    {
        $methods = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (! $route->isFallback && $route->matches($request, false)) {
                $methods = [...$methods, ...$route->methods()];
            }
        }

        return array_values(array_unique(array_diff($methods, ['HEAD'])));
    }
}
