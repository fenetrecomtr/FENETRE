<?php

namespace App\Support\DesignSystem;

/** `Manifest/` altındaki bir veri dosyası: bir bileşen ailesinin sözleşmeleri. */
interface ProvidesComponentContracts
{
    /** @return list<ComponentContract> */
    public static function contracts(): array;
}
