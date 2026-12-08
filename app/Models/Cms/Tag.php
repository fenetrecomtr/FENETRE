<?php

namespace App\Models\Cms;

use App\Models\Cms\Concerns\HasSeo;
use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\HasPublicId;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\TagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Blog etiketi: ad ve slug dil başına JSON'dur; kalıcı silinir (yazı bağları kademeli kalkar). */
#[Fillable(['name', 'slug'])]
#[UseFactory(TagFactory::class)]
class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use BumpsSeoEpoch, HasCleanTranslations, HasFactory, HasPublicId, HasSeo;

    protected $table = 'cms_tags';

    /** @var list<string> */
    public array $translatable = ['name', 'slug'];

    /** @return BelongsToMany<Post, $this> */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'cms_post_tag', 'tag_id', 'post_id');
    }
}
