<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Genel site arama dizini satırı: yayımlı içeriğin dil başına düz metin kopyası. */
#[Fillable(['locale', 'doc_type', 'source_type', 'source_id', 'title', 'url_path', 'excerpt', 'body', 'headings', 'tags', 'search_text', 'published_at', 'boost', 'indexed_at'])]
class SiteSearchDocument extends Model
{
    public $timestamps = false;

    protected $table = 'site_search_documents';

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'indexed_at' => 'datetime',
            'boost' => 'integer',
        ];
    }
}
