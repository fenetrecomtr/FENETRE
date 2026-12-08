<?php

namespace App\Site\Routing;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Öneksiz (ana dil) site rotalarında `siteLocale` parametresini ilk sıraya alır. Laravel denetleyici yöntemine adlı olmayan
 * parametreleri SIRAYLA verir; varsayılan değerli parametre ise adres parametrelerinin ardına eklenir. Önekli rotada
 * `{siteLocale}` zaten ilktir. Bu ara katman sayesinde her iki rota için de denetleyici imzası aynıdır:
 * `__invoke(string $siteLocale, string $diğerParametreler...)`.
 */
final class SiteLocaleParameterFirst
{
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $parameters = $route->parameters();

        if (array_key_first($parameters) !== 'siteLocale' && array_key_exists('siteLocale', $parameters)) {
            foreach (array_keys($parameters) as $name) {
                $route->forgetParameter($name);
            }

            foreach (['siteLocale' => $parameters['siteLocale'], ...$parameters] as $name => $value) {
                $route->setParameter($name, $value);
            }
        }

        return $next($request);
    }
}
