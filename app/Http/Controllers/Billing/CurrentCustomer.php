<?php

namespace App\Http\Controllers\Billing;

use App\Models\Customer;
use App\Models\CustomerAccount;
use Illuminate\Http\Request;
use LogicException;

/**
 * Müşteri alanı isteğinin sahibi. Değerleri yalnız `AuthenticateCustomer` yazar; adreste ya da formda müşteri kimliği
 * yoktur, bu yüzden her sorgu bu kayda kapsanır.
 */
final class CurrentCustomer
{
    public static function of(Request $request): Customer
    {
        $customer = $request->attributes->get('customer');

        return $customer instanceof Customer ? $customer : throw new LogicException('Customer area routes require AuthenticateCustomer.');
    }

    public static function account(Request $request): CustomerAccount
    {
        $account = $request->attributes->get('customerAccount');

        return $account instanceof CustomerAccount ? $account : throw new LogicException('Customer area routes require AuthenticateCustomer.');
    }
}
