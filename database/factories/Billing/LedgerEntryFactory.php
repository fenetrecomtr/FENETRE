<?php

namespace Database\Factories\Billing;

use App\Enums\Billing\LedgerAccount;
use App\Enums\Billing\LedgerDirection;
use App\Enums\Billing\LedgerEntryType;
use App\Enums\Currency;
use App\Models\Billing\LedgerEntry;
use Database\Factories\Billing\Concerns\CreatesCustomers;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LedgerEntry> */
class LedgerEntryFactory extends Factory
{
    use CreatesCustomers;

    protected $model = LedgerEntry::class;

    public function definition(): array
    {
        return [
            'customer_id' => fn (): int => self::newCustomerId(),
            'currency' => Currency::TRY,
            'account' => LedgerAccount::Receivable,
            'direction' => LedgerDirection::Debit,
            'entry_type' => LedgerEntryType::Adjustment,
            'amount' => '10.0000',
            'source_type' => 'factory',
            'source_id' => fake()->unique()->numberBetween(1, 1_000_000),
            'occurred_at' => now(),
        ];
    }
}
