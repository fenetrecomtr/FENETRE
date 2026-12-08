<?php

namespace App\Observers;

use App\Models\Customer;
use App\Models\CustomerAccount;

/**
 * Müşteri kaydının e-postası değiştiğinde eski adresi doğrulamış hesabın erişimi kesilir: kayıt artık başka bir adrese
 * aittir ve yeni adresin sahibi doğrulama yaparak bağlanır.
 */
final class CustomerAccountLinkObserver
{
    public function updated(Customer $customer): void
    {
        if (! $customer->wasChanged('email')) {
            return;
        }

        CustomerAccount::query()
            ->where('customer_id', $customer->id)
            ->where('email', '!=', CustomerAccount::normalizeEmail((string) $customer->email))
            ->update(['customer_id' => null]);
    }
}
