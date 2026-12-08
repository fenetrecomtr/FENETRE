<?php

namespace App\Services\Search\Panel\Documents;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Oluşturucuların ortak tabanı: tam yeniden kurulum sorgusu varsayılan olarak modelin tüm (silinmemiş) kayıtlarıdır. */
abstract class BaseDocumentBuilder implements SearchDocumentBuilder
{
    /** @return Builder<*> */
    public function query(): Builder
    {
        return $this->model()::query();
    }

    /** @return list<string> */
    public function watchedAttributes(): array
    {
        return [];
    }

    /** @return array<class-string<Model>, string> */
    public function relatedModels(): array
    {
        return [];
    }

    /** Boş olabilecek metin alanını kırpılmış metne ya da null'a çevirir. */
    protected function text(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
