<?php

namespace App\Site\Rendering\Sections;

use App\Site\Rendering\ClassDiscovery;
use Illuminate\Contracts\Container\Container;
use LogicException;

/**
 * `Sections/**` altındaki eşleyicileri (alt klasörler dahil) dizinden otomatik bulur; elle kayıt yoktur.
 * Aynı blok anahtarını iki eşleyici bildirirse hata verilir.
 */
final class SectionMapperRegistry
{
    /** @var array<string, SectionMapper>|null */
    private ?array $mappers = null;

    public function __construct(
        private readonly Container $container,
        private readonly ?string $directory = null,
        private readonly string $namespace = 'App\\Site\\Rendering\\Sections',
    ) {}

    /** @return array<string, SectionMapper> Blok anahtarı => eşleyici. */
    public function all(): array
    {
        return $this->mappers ??= $this->discover();
    }

    public function get(string $key): ?SectionMapper
    {
        return $this->all()[$key] ?? null;
    }

    /** @return array<string, SectionMapper> */
    private function discover(): array
    {
        $directory = $this->directory ?? app_path('Site/Rendering/Sections');
        $mappers = [];

        foreach (ClassDiscovery::implementing($directory, $this->namespace, SectionMapper::class) as $class) {
            $mapper = $this->container->make($class);

            if (isset($mappers[$mapper->key()])) {
                throw new LogicException(sprintf('Blok anahtarı birden çok eşleyiciye ait: %s (%s, %s)', $mapper->key(), $mappers[$mapper->key()]::class, $class));
            }

            $mappers[$mapper->key()] = $mapper;
        }

        ksort($mappers);

        return $mappers;
    }
}
