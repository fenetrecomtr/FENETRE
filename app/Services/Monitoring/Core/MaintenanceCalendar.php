<?php

namespace App\Services\Monitoring\Core;

use App\Enums\Monitoring\MaintenanceRecurrence;
use App\Models\Monitoring\MaintenanceWindow;
use App\Support\Monitoring\MaintenanceOccurrence;
use Carbon\CarbonImmutable;

/**
 * Bakım penceresi takvimi: bir pencerenin verilen aralıkla kesişen gerçekleşmelerini üretir (veritabanına dokunmaz).
 *
 * Tekrarlar pencerenin saat dilimindeki yerel duvar saatini korur (yaz saati geçişinde 02:30 hep 02:30'dur;
 * o gün var olmayan bir saate denk gelirse PHP ileri kaydırır). Her tekrar ilk başlangıçtan hesaplanır,
 * önceki tekrardan değil: ayın 31'inde başlayan aylık pencere kısa aylarda ayın son gününe düşer, sonraki
 * ay yine 31'ine döner. Süre gerçek (geçen) dakikadır; pencere gece yarısını ve gün sınırlarını aşabilir.
 */
class MaintenanceCalendar
{
    /** Tek çağrıda üretilecek en çok gerçekleşme (sonsuz döngü koruması). */
    private const MAX_OCCURRENCES = 5000;

    /**
     * `[from, to)` ile kesişen gerçekleşmeler, başlangıca göre sıralı.
     *
     * @return list<MaintenanceOccurrence>
     */
    public function occurrencesBetween(MaintenanceWindow $window, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $first = CarbonImmutable::instance($window->starts_at)->setTimezone($window->timezone);
        $recurrence = $window->recurrence;
        $endsAt = $window->recurrence_ends_at;

        $occurrences = [];
        $index = $recurrence === MaintenanceRecurrence::None ? 0 : $this->firstIndex($window, $first, $from);

        for ($i = 0; $i < self::MAX_OCCURRENCES; $i++, $index++) {
            $start = $this->nth($first, $recurrence, $index);

            if ($start->greaterThanOrEqualTo($to)) {
                break;
            }

            if ($endsAt !== null && $start->greaterThan($endsAt)) {
                break;
            }

            $end = $start->addMinutes($window->duration_minutes);

            if ($end->greaterThan($from)) {
                $occurrences[] = new MaintenanceOccurrence($window, $start, $end);
            }

            if ($recurrence === MaintenanceRecurrence::None) {
                break;
            }
        }

        return $occurrences;
    }

    /** `index`. gerçekleşmenin başlangıcı (0 = ilk). */
    private function nth(CarbonImmutable $first, MaintenanceRecurrence $recurrence, int $index): CarbonImmutable
    {
        return match ($recurrence) {
            MaintenanceRecurrence::None => $first,
            MaintenanceRecurrence::Daily => $first->addDays($index),
            MaintenanceRecurrence::Weekly => $first->addWeeks($index),
            MaintenanceRecurrence::Monthly => $first->addMonthsNoOverflow($index),
        };
    }

    /**
     * Taramaya başlanacak ilk indeks: `from`'dan önce bitmiş gerçekleşmeleri atlar. Uzun pencereler (en çok
     * 7 gün) önceki tekrardan taşabileceği için süre kadar geri çekilir.
     */
    private function firstIndex(MaintenanceWindow $window, CarbonImmutable $first, CarbonImmutable $from): int
    {
        $elapsed = $from->getTimestamp() - $first->getTimestamp() - $window->duration_minutes * 60;

        if ($elapsed <= 0) {
            return 0;
        }

        $index = match ($window->recurrence) {
            MaintenanceRecurrence::Daily => intdiv($elapsed, 86400),
            MaintenanceRecurrence::Weekly => intdiv($elapsed, 604800),
            // Ay en az 28 gündür: sayı gerçek ay sayısından büyük olamaz.
            MaintenanceRecurrence::Monthly => intdiv($elapsed, 31 * 86400),
            MaintenanceRecurrence::None => 0,
        };

        return max(0, $index - 1);
    }
}
