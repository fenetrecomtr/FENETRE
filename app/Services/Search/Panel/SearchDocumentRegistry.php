<?php

namespace App\Services\Search\Panel;

use App\Services\Search\Panel\Documents\CustomerDocumentBuilder;
use App\Services\Search\Panel\Documents\InstallationDocumentBuilder;
use App\Services\Search\Panel\Documents\InvoiceDocumentBuilder;
use App\Services\Search\Panel\Documents\LicenseDocumentBuilder;
use App\Services\Search\Panel\Documents\OrderDocumentBuilder;
use App\Services\Search\Panel\Documents\PageDocumentBuilder;
use App\Services\Search\Panel\Documents\PostDocumentBuilder;
use App\Services\Search\Panel\Documents\SearchDocumentBuilder;
use App\Services\Search\Panel\Documents\TicketDocumentBuilder;
use App\Services\Search\Panel\Documents\UserDocumentBuilder;
use App\Services\Search\SearchEntityType;
use Closure;

/**
 * Aranabilir kaynakların tek kayıt defteri: varlık türü -> belge oluşturucu. Yeni aranabilir model eklemek için
 * bir `SearchDocumentBuilder` yazılır ve `defaults()` listesine tek satır eklenir; ya da başka bir alan `extend()` kullanır.
 * Modeli/sınıfı henüz var olmayan kayıtlar sessizce atlanır.
 */
final class SearchDocumentRegistry
{
    /** @var list<Closure(): iterable<SearchDocumentBuilder>> */
    private static array $extensions = [];

    /** @param  Closure(): iterable<SearchDocumentBuilder>  $extension */
    public static function extend(Closure $extension): void
    {
        self::$extensions[] = $extension;
    }

    /** Kayıtlı eklentileri temizler (testler için). */
    public static function flush(): void
    {
        self::$extensions = [];
    }

    /** @return array<string, SearchDocumentBuilder> Varlık türü değeri => oluşturucu. */
    public function all(): array
    {
        $builders = [];

        foreach ([...$this->defaults(), ...array_merge(...array_map(fn (Closure $extension): array => [...$extension()], self::$extensions))] as $builder) {
            if (class_exists($builder->model())) {
                $builders[$builder->type()->value] = $builder;
            }
        }

        return $builders;
    }

    public function for(SearchEntityType $type): ?SearchDocumentBuilder
    {
        return $this->all()[$type->value] ?? null;
    }

    /** Verilen model sınıfının belgelerini üreten oluşturucu; model aranabilir değilse null. */
    public function forModel(string $modelClass): ?SearchDocumentBuilder
    {
        foreach ($this->all() as $builder) {
            if ($builder->model() === $modelClass) {
                return $builder;
            }
        }

        return null;
    }

    /** @return list<SearchDocumentBuilder> */
    private function defaults(): array
    {
        return [
            new CustomerDocumentBuilder,
            new InstallationDocumentBuilder,
            new LicenseDocumentBuilder,
            new TicketDocumentBuilder,
            new OrderDocumentBuilder,
            new InvoiceDocumentBuilder,
            new UserDocumentBuilder,
            new PageDocumentBuilder,
            new PostDocumentBuilder,
        ];
    }
}
