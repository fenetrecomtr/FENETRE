<?php

namespace App\Services\Support;

use App\Models\Support\TicketCounter;
use Illuminate\Support\Facades\DB;

/**
 * Boşluksuz talep numarası: `{ÖN EK}-{YYYY}-{000000}`. Sayaç yıl başına tutulur ve satır kilidiyle artar;
 * çağıran işlem geri alınırsa sayaç da geri alınır, böylece numara atlanmaz.
 */
class TicketNumberGenerator
{
    public function next(): string
    {
        $year = (int) now()->format('Y');

        return DB::transaction(function () use ($year): string {
            // Yıl satırı yoksa oluştur (eşzamanlı ilk çağrılarda çakışmayı yok say), sonra kilitle.
            TicketCounter::query()->insertOrIgnore(['year' => $year, 'last_number' => 0]);

            $counter = TicketCounter::query()->whereKey($year)->lockForUpdate()->firstOrFail();
            $number = $counter->last_number + 1;

            TicketCounter::query()->whereKey($year)->update(['last_number' => $number]);

            return sprintf('%s-%d-%06d', config('support.ticket_prefix'), $year, $number);
        });
    }
}
