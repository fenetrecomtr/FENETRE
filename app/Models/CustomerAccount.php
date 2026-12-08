<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\CustomerAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * Müşteri alanına giriş hesabı (`customer` koruyucusu). Yönetim kullanıcısı DEĞİLDİR: rolü, izni ve panel erişimi yoktur.
 * Müşteri kaydına (`customer`) bağlantı yalnız e-posta doğrulandıktan sonra `CustomerLinker` tarafından kurulur.
 * Parolası boş hesap giriş yapamaz; sahibi parolasını sıfırlama bağlantısıyla belirler.
 *
 * @property string $public_id
 * @property int|null $customer_id
 * @property string $name
 * @property string $email
 * @property string|null $password
 * @property string $locale
 * @property Carbon|null $email_verified_at
 */
#[Fillable(['name', 'email', 'password', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class CustomerAccount extends Authenticatable
{
    /** @use HasFactory<CustomerAccountFactory> */
    use HasFactory, HasPublicId;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function isVerified(): bool
    {
        return $this->email_verified_at !== null;
    }

    /** E-posta her zaman küçük harfli saklanır; arama da aynı biçimi kullanır. */
    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public static function findByEmail(string $email): ?self
    {
        return self::query()->where('email', self::normalizeEmail($email))->first();
    }
}
