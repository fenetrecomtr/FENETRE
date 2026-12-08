<?php

namespace App\Models\Cms;

use App\Enums\Cms\FormKey;
use App\Enums\Cms\SubmissionStatus;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\User;
use Database\Factories\Cms\FormSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Genel site formundan gelen kayıt (iskelet). Kişisel alanlar şifreli saklanır; e-posta ve IP yalnızca
 * HMAC özeti olarak aranabilir. Günlüğe yalnız durum alanları girer, kişisel veri girmez.
 *
 * @property FormKey $form_key
 */
#[Fillable([
    'form_key', 'locale', 'name', 'email', 'phone', 'company', 'subject', 'message', 'payload',
    'consent_version', 'consented_at', 'user_agent', 'spam_score', 'status', 'handled_by', 'handled_at',
])]
#[Hidden(['email_hash', 'ip_hash'])]
#[UseFactory(FormSubmissionFactory::class)]
class FormSubmission extends Model
{
    /** @use HasFactory<FormSubmissionFactory> */
    use HasFactory, HasPublicId, LogsModelActivity, SoftDeletes;

    protected $table = 'cms_form_submissions';

    protected static string $activityLogName = 'cms';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['form_key', 'status', 'handled_by', 'handled_at'];

    protected $attributes = ['status' => 'new', 'spam_score' => 0];

    protected function casts(): array
    {
        return [
            'form_key' => FormKey::class,
            'status' => SubmissionStatus::class,
            'name' => 'encrypted',
            'email' => 'encrypted',
            'phone' => 'encrypted',
            'message' => 'encrypted',
            'payload' => 'array',
            'consented_at' => 'datetime',
            'handled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (FormSubmission $submission): void {
            if ($submission->isDirty('email')) {
                $submission->email_hash = self::digest((string) $submission->email);
            }
        });
    }

    /** E-posta/IP gibi değerlerin aranabilir, geri çevrilemez özeti (uygulama anahtarıyla HMAC). */
    public static function digest(string $value): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($value)), (string) config('app.key'));
    }

    /** İstemci IP'sini ham saklamadan özetler. */
    public function rememberIp(string $ip): void
    {
        $this->ip_hash = self::digest($ip);
    }

    /** @return BelongsTo<User, $this> */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
