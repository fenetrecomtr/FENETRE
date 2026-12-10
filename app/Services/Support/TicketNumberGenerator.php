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
            // Tek atomik ifade: satır yoksa 1 ile oluşur, varsa artar. "Ekle-yoksay + kilitli oku" kalıbı eşzamanlı
            // ilk çağrılarda kilitlenmeye (deadlock) yol açtığı için kullanılmaz (bkz. BillingNumberGenerator).
            TicketCounter::query()->upsert(
                [['year' => $year, 'last_number' => 1]],
                ['year'],
                ['last_number' => DB::raw('last_number + 1')],
            );

            // Satır bu işlemde özel kilitlidir; okuma, işlem bitene dek sıradaki numarayı başkasına vermez.
            $number = (int) TicketCounter::query()->whereKey($year)->lockForUpdate()->value('last_number');

            return sprintf('%s-%d-%06d', config('support.ticket_prefix'), $year, $number);
        });
    }
}
