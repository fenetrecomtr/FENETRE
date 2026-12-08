<?php

namespace App\Services\Comms;

use App\Enums\Comms\Audience;
use App\Enums\Comms\MessageChannel;
use App\Enums\UserRole;
use App\Models\Comms\ContactPreference;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Bildirimin tek bir alıcısı: kim olduğu, hangi dilde ve hangi adreslerle ulaşılacağı.
 * Kullanıcı, müşteri, iletişim kişisi veya ham adres tek biçimde taşınır; dağıtıcı yalnız bu nesneyle çalışır.
 */
final readonly class Recipient
{
    public const TYPE_USER = 'user';

    public const TYPE_CUSTOMER = 'customer';

    public const TYPE_CONTACT = 'contact';

    public const TYPE_RAW = 'raw';

    public function __construct(
        public string $type,
        public ?int $id,
        public ?string $name,
        public ?string $email,
        public ?string $phone,
        public string $locale,
        public Audience $audience,
        public ?Model $model = null,
        public ?UserRole $role = null,
    ) {}

    public static function forUser(User $user, Audience $audience = Audience::Staff): self
    {
        return new self(self::TYPE_USER, $user->getKey(), $user->name, $user->email, null, self::locale($user->locale), $audience, $user, $user->role);
    }

    /** Müşteri: birincil iletişim kişisi varsa onun adresleri, yoksa müşteri kaydının kendi adresleri kullanılır. */
    public static function forCustomer(Customer $customer, Audience $audience = Audience::Customer): self
    {
        $primary = CustomerContact::query()->where('customer_id', $customer->getKey())->where('is_primary', true)->first();

        return new self(
            self::TYPE_CUSTOMER,
            $customer->getKey(),
            $primary->name ?? $customer->name,
            $primary?->email ?: $customer->email,
            $primary?->phone ?: $customer->phone,
            self::locale($customer->locale),
            $audience,
            $customer,
        );
    }

    public static function forContact(CustomerContact $contact, Audience $audience = Audience::Contact): self
    {
        return new self(
            self::TYPE_CONTACT,
            $contact->getKey(),
            $contact->name,
            $contact->email,
            $contact->phone,
            self::locale($contact->customer?->locale),
            $audience,
            $contact,
        );
    }

    /** Kayıtsız alıcı (örn. durum sayfası abonesi, eski e-posta adresi). */
    public static function raw(?string $email, ?string $locale = null, ?string $name = null, ?string $phone = null, Audience $audience = Audience::Customer): self
    {
        return new self(self::TYPE_RAW, null, $name, $email, $phone, self::locale($locale), $audience);
    }

    /** Aynı alıcıyı başka dilde (örn. bildirimde açıkça seçilen dil) verir. */
    public function withLocale(string $locale): self
    {
        return new self($this->type, $this->id, $this->name, $this->email, $this->phone, $locale, $this->audience, $this->model, $this->role);
    }

    /** Kanalın adresi; yoksa null (kanal bu alıcı için kullanılamaz). */
    public function addressFor(MessageChannel $channel): ?string
    {
        $address = match ($channel->templateChannel()) {
            MessageChannel::Mail => $this->email,
            MessageChannel::Sms => $this->phone,
            default => null,
        };

        return filled($address) ? Address::normalize($channel, $address) : null;
    }

    /** Panel içi bildirim yalnız yönetici kullanıcılara düşer. */
    public function isUser(): bool
    {
        return $this->model instanceof User;
    }

    /** Aynı alıcıyı tekrarlardan ayıran kararlı anahtar (fırtına bastırma ve tekilleştirme). */
    public function key(): string
    {
        return $this->id !== null
            ? $this->type.':'.$this->id
            : 'raw:'.Address::hash(MessageChannel::Mail, (string) ($this->email ?? $this->phone));
    }

    /**
     * Abonelik tercihinin tutulduğu kayıtlar: önce kişi, sonra bağlı olduğu müşteri.
     *
     * @return list<array{0: string, 1: int}>
     */
    public function preferenceKeys(): array
    {
        $keys = [];

        if ($this->model instanceof CustomerContact) {
            $keys[] = [ContactPreference::TYPE_CONTACT, (int) $this->model->getKey()];

            if ($this->model->customer_id) {
                $keys[] = [ContactPreference::TYPE_CUSTOMER, (int) $this->model->customer_id];
            }
        }

        if ($this->model instanceof Customer) {
            $keys[] = [ContactPreference::TYPE_CUSTOMER, (int) $this->model->getKey()];
        }

        return $keys;
    }

    private static function locale(?string $locale): string
    {
        return $locale !== null && in_array($locale, array_keys((array) config('locales.supported')), true)
            ? $locale
            : (string) config('locales.default');
    }
}
