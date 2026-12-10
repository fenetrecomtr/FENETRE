<?php

namespace App\Models\Support;

use App\Models\Concerns\TracksAuthors;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Serbest talep etiketi; adı küçük harfe normalize edilir. */
#[Fillable(['name', 'color'])]
class SupportTag extends Model
{
    use TracksAuthors;

    protected $table = 'support_tags';

    /** @return Attribute<string, string> */
    protected function name(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => self::normalize($value));
    }

    /**
     * Etiket adını tek biçime indirir: kırpar ve küçük harfe çevirir.
     * `mb_strtolower` büyük "İ" harfini "i" + birleşen nokta (U+0307) yaptığı için "İade" ile "iade" ayrı etiket
     * olurdu; bu yüzden "İ" önce düz "i"ye çevrilir. Etiket eşleştirmesi yapan her yer bu yöntemi kullanır.
     */
    public static function normalize(string $name): string
    {
        return mb_strtolower(str_replace('İ', 'i', trim($name)));
    }

    /** @return BelongsToMany<Ticket, $this> */
    public function tickets(): BelongsToMany
    {
        return $this->belongsToMany(Ticket::class, 'support_ticket_tag', 'tag_id', 'ticket_id');
    }
}
