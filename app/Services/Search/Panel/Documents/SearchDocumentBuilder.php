<?php

namespace App\Services\Search\Panel\Documents;

use App\Services\Search\SearchEntityType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Bir kaynak modelden arama belgelerini üretir. Yeni aranabilir model = yeni bir oluşturucu sınıfı +
 * `SearchDocumentRegistry` içinde tek satır. Oluşturucu yalnız kendi alanının sütunlarını okur.
 */
interface SearchDocumentBuilder
{
    /** Bu oluşturucunun ürettiği varlık türü. */
    public function type(): SearchEntityType;

    /** @return class-string<Model> */
    public function model(): string;

    /**
     * Kaydın arama belgeleri (dile bağlı kayıtlar için dil başına bir belge). Aranabilir olmayan kayıt için boş liste.
     *
     * @return list<SearchDocumentData>
     */
    public function build(Model $record): array;

    /**
     * Tam yeniden kurulumda dilimlenerek okunacak kaynak sorgusu (ilişkiler önceden yüklenmiş).
     *
     * @return Builder<*>
     */
    public function query(): Builder;

    /**
     * Değişince belgeyi yeniden kurdurması gereken kaynak sütunları. Boş liste "her kayıt" demektir. Sık değişen
     * ama aranmayan sütunlar (örn. son etkinlik zamanı) yüzünden gereksiz yeniden dizinleme yapılmaz.
     *
     * @return list<string>
     */
    public function watchedAttributes(): array;

    /**
     * Bu kaydın belgesini etkileyen ilişkili modeller: `[ilişkili model sınıfı => ana kayda giden ilişki adı]`
     * (örn. müşteri kişisi değişince müşteri belgesi yenilenir).
     *
     * @return array<class-string<Model>, string>
     */
    public function relatedModels(): array;
}
