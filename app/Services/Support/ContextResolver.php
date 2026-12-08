<?php

namespace App\Services\Support;

use App\Models\Customer;
use App\Models\CustomerContact;

/**
 * İstekçi e-postasından müşteri bağlamını bulur. Yalnız TEK ve kesin eşleşme bağlanır; e-posta birden çok
 * müşteriyle eşleşiyorsa bağ kurulmaz ("eşleşmedi" olarak kalır, ajan elle bağlar).
 * Lisans/kurulum bağlamı ERP kanalı görevinin kapsamındadır.
 */
class ContextResolver
{
    /** @return array{customer_id: int|null, contact_id: int|null} */
    public function fromEmail(string $email): array
    {
        $email = mb_strtolower(trim($email));

        $contacts = CustomerContact::query()->where('email', $email)->get(['id', 'customer_id']);
        $customerIds = $contacts->pluck('customer_id')->unique();

        if ($customerIds->count() === 1) {
            return ['customer_id' => (int) $customerIds->first(), 'contact_id' => $contacts->count() === 1 ? (int) $contacts->first()->id : null];
        }

        if ($customerIds->count() > 1) {
            return ['customer_id' => null, 'contact_id' => null];
        }

        $customers = Customer::query()->where('email', $email)->limit(2)->pluck('id');

        return ['customer_id' => $customers->count() === 1 ? (int) $customers->first() : null, 'contact_id' => null];
    }
}
