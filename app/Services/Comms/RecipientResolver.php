<?php

namespace App\Services\Comms;

use App\Enums\Comms\Audience;
use App\Enums\Comms\NotificationCategory;
use App\Enums\Comms\NotificationEvent;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Olayın kitlesini somut alıcılara çevirir.
 *
 * Bağlam anahtarları: `recipients` (açık liste; verilirse kitle çözümlemesi yapılmaz), `customer`, `contact`.
 * Yönetici kitlesi etkin kullanıcılardır; kimin alacağını son olarak `PreferenceEvaluator` (izin + matris) belirler.
 */
class RecipientResolver
{
    /**
     * @param  array<string, mixed>  $context
     * @return list<Recipient>
     */
    public function resolve(NotificationEvent $event, array $context = []): array
    {
        $explicit = $context['recipients'] ?? null;

        $recipients = $explicit !== null
            ? array_map(fn (mixed $item): Recipient => $this->fromExplicit($event, $item), array_values((array) $explicit))
            : $this->fromAudiences($event, $context);

        return $this->unique($recipients);
    }

    /**
     * Açıkça alıcı verildi mi (varsayılan kapalı hücreler yabancı alıcıda açık sayılsın diye dağıtıcı sorar).
     *
     * @param  array<string, mixed>  $context
     */
    public function isExplicit(array $context): bool
    {
        return array_key_exists('recipients', $context) && $context['recipients'] !== null;
    }

    /**
     * @param  array<string, mixed>  $context
     * @return list<Recipient>
     */
    private function fromAudiences(NotificationEvent $event, array $context): array
    {
        $recipients = [];

        foreach ($event->spec()->audienceList() as $audience) {
            array_push($recipients, ...match ($audience) {
                Audience::Staff => $this->staff(),
                Audience::Customer => $this->customer($event, $context),
                Audience::Contact => $this->contact($context),
                Audience::User => [],
            });
        }

        return $recipients;
    }

    /** @return list<Recipient> */
    private function staff(): array
    {
        return array_values(User::query()->where('is_active', true)->get()
            ->map(fn (User $user): Recipient => Recipient::forUser($user))
            ->all());
    }

    /**
     * @param  array<string, mixed>  $context
     * @return list<Recipient>
     */
    private function customer(NotificationEvent $event, array $context): array
    {
        $customer = $context['customer'] ?? ($context['subject'] ?? null);

        if (! $customer instanceof Customer) {
            return [];
        }

        $customerRecipient = Recipient::forCustomer($customer);

        return [$customerRecipient, ...$this->billingContacts($event, $customer, $customerRecipient)];
    }

    /**
     * Ödeme/abonelik (billing) iletileri, müşterinin kendi adresine ek olarak "fatura iletilerini al" bayrağı taşıyan
     * kişilere de gider. Müşteri alıcısının ÇÖZÜMLENMİŞ adresiyle (birincil kişi varsa onun adresi) aynı adresi taşıyan kişi
     * atlanır (aynı iletinin iki kez gitmesini önler).
     *
     * @return list<Recipient>
     */
    private function billingContacts(NotificationEvent $event, Customer $customer, Recipient $customerRecipient): array
    {
        if ($event->spec()->category !== NotificationCategory::Billing || ! $event->spec()->hasAudience(Audience::Customer)) {
            return [];
        }

        $audience = $this->audienceFor($event, [Audience::Contact, Audience::Customer]);

        return array_values($customer->contacts()
            ->where('receives_billing', true)
            ->whereNotNull('email')
            ->when($customerRecipient->email, fn ($query, string $email) => $query->where('email', '!=', $email))
            ->get()
            ->map(fn (CustomerContact $contact): Recipient => Recipient::forContact($contact, $audience))
            ->all());
    }

    /**
     * @param  array<string, mixed>  $context
     * @return list<Recipient>
     */
    private function contact(array $context): array
    {
        $contact = $context['contact'] ?? null;

        return match (true) {
            $contact instanceof CustomerContact => [Recipient::forContact($contact)],
            $contact instanceof Recipient => [$contact],
            default => [],
        };
    }

    /** Açık alıcıyı olayın uygun kitlesiyle eşler (kullanıcı -> yönetici/ilgili kullanıcı, müşteri -> müşteri ...). */
    private function fromExplicit(NotificationEvent $event, mixed $item): Recipient
    {
        return match (true) {
            $item instanceof Recipient => $item,
            $item instanceof User => Recipient::forUser($item, $this->audienceFor($event, [Audience::Staff, Audience::User])),
            $item instanceof Customer => Recipient::forCustomer($item, $this->audienceFor($event, [Audience::Customer, Audience::Contact])),
            $item instanceof CustomerContact => Recipient::forContact($item, $this->audienceFor($event, [Audience::Contact, Audience::Customer])),
            is_string($item) => Recipient::raw($item, audience: $this->audienceFor($event, [Audience::Customer, Audience::Contact])),
            $item instanceof Model => throw new \InvalidArgumentException('Desteklenmeyen alıcı modeli: '.$item::class),
            default => throw new \InvalidArgumentException('Alıcı bir kullanıcı, müşteri, iletişim kişisi, Recipient veya e-posta adresi olmalıdır.'),
        };
    }

    /**
     * Olayda tanımlı olan ilk kitleyi seçer; hiçbiri yoksa olayın ilk kitlesi kullanılır.
     *
     * @param  list<Audience>  $preferred
     */
    private function audienceFor(NotificationEvent $event, array $preferred): Audience
    {
        $spec = $event->spec();

        foreach ($preferred as $audience) {
            if ($spec->hasAudience($audience)) {
                return $audience;
            }
        }

        return $spec->audienceList()[0];
    }

    /**
     * @param  list<Recipient>  $recipients
     * @return list<Recipient>
     */
    private function unique(array $recipients): array
    {
        $seen = [];

        foreach ($recipients as $recipient) {
            $seen[$recipient->key()] ??= $recipient;
        }

        return array_values($seen);
    }
}
