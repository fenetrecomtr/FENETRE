<?php

namespace App\Models\Comms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Şablonun belirli bir sürümdeki tam içeriği. Salt-ekleme: güncellenemez ve tek tek silinemez. */
#[Fillable(['template_id', 'version', 'subject', 'body', 'action_label', 'preheader', 'changed_by', 'change_note'])]
class CommsTemplateVersion extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'comms_template_versions';

    protected function casts(): array
    {
        return [
            'subject' => 'array',
            'body' => 'array',
            'action_label' => 'array',
            'preheader' => 'array',
            'version' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Şablon sürümleri değiştirilemez.'));
        static::deleting(fn () => throw new LogicException('Şablon sürümleri tek tek silinemez.'));
    }

    /** @return BelongsTo<CommsTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(CommsTemplate::class, 'template_id');
    }
}
