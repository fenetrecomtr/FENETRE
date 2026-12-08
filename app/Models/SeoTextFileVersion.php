<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** GEO metin dosyasının bir sürümü; salt-ekleme kaydıdır (güncellenmez). */
#[Fillable(['version', 'mode', 'content_before', 'content_after', 'content_checksum', 'changed_by', 'note'])]
class SeoTextFileVersion extends Model
{
    public const UPDATED_AT = null;

    /** @return BelongsTo<SeoTextFile, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(SeoTextFile::class, 'seo_text_file_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
