<?php

namespace App\Site\Rendering;

use App\Site\Rendering\Handlers\SiteHandler;
use Illuminate\Contracts\Container\Container;
use LogicException;

/**
 * `Handlers/**` altındaki işleyicileri dizinden otomatik bulur ve bağlama uygun, en yüksek öncelikli olanı seçer.
 */
final class HandlerRegistry
{
    /** @var list<SiteHandler>|null Öncelik sırasıyla (yüksekten düşüğe). */
    private ?array $handlers = null;

    public function __construct(
        private readonly Container $container,
        private readonly ?string $directory = null,
        private readonly string $namespace = 'App\\Site\\Rendering\\Handlers',
    ) {}

    /** @return list<SiteHandler> Tüm işleyiciler, öncelik sırasıyla. */
    public function all(): array
    {
        return $this->handlers ??= $this->discover();
    }

    /**
     * Bağlamı işleyecek işleyici; hiçbiri uymuyorsa null.
     *
     * @throws LogicException Eşit öncelikli iki işleyici aynı bağlama uyarsa.
     */
    public function for(SiteContext $context): ?SiteHandler
    {
        $matching = array_values(array_filter($this->all(), fn (SiteHandler $handler): bool => $handler->supports($context)));

        if (isset($matching[1]) && $matching[0]->priority() === $matching[1]->priority()) {
            throw new LogicException(sprintf('Aynı öncelikli işleyiciler bağlama uyuyor: %s, %s', $matching[0]::class, $matching[1]::class));
        }

        return $matching[0] ?? null;
    }

    /** @return list<SiteHandler> */
    private function discover(): array
    {
        $directory = $this->directory ?? app_path('Site/Rendering/Handlers');

        $handlers = array_map(
            fn (string $class): SiteHandler => $this->container->make($class),
            ClassDiscovery::implementing($directory, $this->namespace, SiteHandler::class),
        );

        usort($handlers, fn (SiteHandler $a, SiteHandler $b): int => $b->priority() <=> $a->priority());

        return $handlers;
    }
}
