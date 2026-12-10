<?php

namespace App\Services\Accounts;

use App\Enums\CustomerStatus;
use App\Enums\CustomerType;
use App\Models\Customer;
use App\Models\CustomerAccount;
use Illuminate\Support\Facades\DB;

/**
 * Doğrulanmış hesabı müşteri kaydına bağlar. Bağlantı YALNIZ e-posta doğrulandıktan sonra kurulur: aynı adresli, başka
 * hesaba bağlı olmayan en eski kayıt devralınır; yoksa yeni bir bireysel kayıt açılır. Bağlı kayıt silinmişse hesap
 * alana giremez (yeni kayıt açılmaz).
 */
final class CustomerLinker
{
    public function link(CustomerAccount $account): ?Customer
    {
        if (! $account->isVerified()) {
            return null;
        }

        // Hızlı yol: hesap zaten bağlıysa (her müşteri alanı isteği) kilitsiz okunur; işlem ve satır kilidi yalnız ilk bağlamada gerekir.
        if ($account->customer_id !== null) {
            $customer = Customer::query()->find($account->customer_id);
            $account->setRelation('customer', $customer);

            return $customer;
        }

        return DB::transaction(function () use ($account): ?Customer {
            $locked = CustomerAccount::query()->lockForUpdate()->findOrFail($account->id);

            $customer = $locked->customer_id !== null
                ? Customer::query()->find($locked->customer_id)
                : $this->claimable($locked) ?? $this->create($locked);

            if ($customer !== null && $locked->customer_id === null) {
                $locked->forceFill(['customer_id' => $customer->id])->save();
            }

            $account->forceFill(['customer_id' => $locked->customer_id])->syncOriginalAttribute('customer_id');
            $account->setRelation('customer', $customer);

            return $customer;
        });
    }

    private function claimable(CustomerAccount $account): ?Customer
    {
        return Customer::query()
            ->whereRaw('LOWER(email) = ?', [$account->email])
            ->whereNotIn('id', CustomerAccount::query()->whereNotNull('customer_id')->select('customer_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->first();
    }

    private function create(CustomerAccount $account): Customer
    {
        return Customer::query()->create([
            'type' => CustomerType::Individual,
            'name' => $account->name,
            'email' => $account->email,
            'locale' => $account->locale,
            'status' => CustomerStatus::Active,
        ]);
    }
}
