<?php

namespace App\Site\Routing;

use Illuminate\Routing\Route;

/**
 * `SiteRoute` ile kaydedilen iki rotanın (öneksiz + önekli) ortak akıcı arayüzü: `middleware()` ve `where()` çağrıları
 * her ikisine de uygulanır.
 */
final class SiteRouteRegistration
{
    /** Önekli (ana dil dışı) rota adının soneki. */
    public const LOCALIZED_SUFFIX = '.localized';

    public function __construct(
        private readonly Route $default,
        private readonly Route $localized,
    ) {}

    /** @param  array<int, string>|string  $middleware */
    public function middleware(array|string $middleware): self
    {
        $this->each(fn (Route $route) => $route->middleware($middleware));

        return $this;
    }

    /** @param  array<string, string>|string  $name */
    public function where(array|string $name, ?string $expression = null): self
    {
        $this->each(fn (Route $route) => $route->where($name, $expression));

        return $this;
    }

    /** @param  callable(Route): mixed  $callback */
    private function each(callable $callback): void
    {
        $callback($this->localized);
        $callback($this->default);
    }
}
