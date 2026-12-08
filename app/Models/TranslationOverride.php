<?php

namespace App\Models;

use App\Models\Concerns\LogsModelActivity;
use Illuminate\Database\Eloquent\Model;

/**
 * Dil dosyasındaki bir çeviri anahtarının panelden verilen değeri.
 *
 * @property string $locale
 * @property string $group Dil dosyası adı (örn. "settings").
 * @property string $key Dosya içindeki noktalı anahtar (örn. "general.title").
 * @property string $value
 */
class TranslationOverride extends Model
{
    use LogsModelActivity;

    protected static string $activityLogName = 'translations';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['locale', 'group', 'key', 'value'];

    protected $fillable = ['locale', 'group', 'key', 'value', 'updated_by'];
}
