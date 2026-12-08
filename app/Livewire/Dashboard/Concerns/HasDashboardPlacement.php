<?php

namespace App\Livewire\Dashboard\Concerns;

/**
 * Kontrol paneli yerleşiminde kullanıcının seçtiği sütun genişliğini bileşene taşır. Genişlik istemciden gelebilen
 * bir Livewire özelliğidir; bu yüzden yalnız ızgaranın izinli değerleri kabul edilir, diğerleri bileşenin kendi
 * varsayılan genişliğine döner.
 */
trait HasDashboardPlacement
{
    /** Ayarlanmadıysa (0) bileşenin varsayılan genişliği kullanılır. */
    public int $span = 0;

    /** @return int|string|array<string, int|null> */
    public function getColumnSpan(): int|string|array
    {
        if (in_array($this->span, [4, 6, 8, 12], true)) {
            // Orta ekranda ızgara 6 sütundur: dar bileşenler yan yana (3), geniş olanlar tam satır (6) kaplar.
            return ['default' => 1, 'md' => $this->span >= 8 ? 6 : 3, 'xl' => $this->span];
        }

        return $this->columnSpan;
    }
}
