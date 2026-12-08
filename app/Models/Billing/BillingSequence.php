<?php

namespace App\Models\Billing;

use App\Enums\Billing\BillingSequenceScope;
use Illuminate\Database\Eloquent\Model;

/**
 * Aralıksız belge numarası sayacı (kapsam + yıl başına tek satır). Yalnızca `BillingNumberGenerator` yazar.
 *
 * @property BillingSequenceScope $scope
 * @property int $year
 * @property int $last_number
 */
class BillingSequence extends Model
{
    protected function casts(): array
    {
        return [
            'scope' => BillingSequenceScope::class,
            'year' => 'integer',
            'last_number' => 'integer',
        ];
    }
}
