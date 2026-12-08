<?php

namespace App\Models\Cms;

use App\Enums\Cms\BlockSet;
use App\Enums\Cms\CatalogSubject;
use App\Models\Cms\Concerns\HasContentTranslations;
use App\Models\Cms\Concerns\HasSeo;
use App\Models\Cms\Contracts\PublishableContent;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Models\Module;
use App\Models\Plan;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\CatalogProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Plan veya modülün pazarlama profili. Fiyat ve kapsam katalogdan okunur; profil yalnız anlatım ve SEO taşır.
 * Katalog modellerine dokunulmaz, bu yüzden bağ polimorfik ilişki yerine tür + kimlik çiftidir.
 *
 * @property CatalogSubject $profilable_type
 * @property int $profilable_id
 */
#[Fillable(['profilable_type', 'profilable_id'])]
#[UseFactory(CatalogProfileFactory::class)]
class CatalogProfile extends Model implements PublishableContent
{
    /** @use HasFactory<CatalogProfileFactory> */
    use BumpsSeoEpoch, HasContentTranslations, HasFactory, HasPublicId, HasSeo, LogsModelActivity, TracksAuthors;

    protected $table = 'cms_catalog_profiles';

    protected static string $activityLogName = 'cms';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['profilable_type', 'profilable_id'];

    protected function casts(): array
    {
        return ['profilable_type' => CatalogSubject::class];
    }

    /** @return HasMany<CatalogProfileTranslation, $this> */
    public function translations(): HasMany
    {
        return $this->hasMany(CatalogProfileTranslation::class, 'profile_id');
    }

    /** Bağlı plan ya da modül; katalogdan silinmişse null. */
    public function subject(): Plan|Module|null
    {
        return $this->profilable_type->modelClass()::query()->find($this->profilable_id);
    }

    /** Profil, bağlı katalog kaydı pasif ya da silinmişken hiçbir dilde yayımlanamaz. */
    public function isUnavailable(): bool
    {
        $subject = $this->subject();

        return $subject === null || $subject->trashed() || ! $subject->is_active;
    }

    public function blockSet(): BlockSet
    {
        return BlockSet::Catalog;
    }
}
