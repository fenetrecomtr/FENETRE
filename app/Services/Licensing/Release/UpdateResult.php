<?php

namespace App\Services\Licensing\Release;

use App\Models\LicenseRelease;
use App\Services\Licensing\Answer;

/** Güncelleme ucunun imzalanmamış cevabı ve (sunulduysa) sunulan sürüm; istek günlüğüne sürüm bağı yazılır. */
final readonly class UpdateResult
{
    public function __construct(public Answer $answer, public ?LicenseRelease $release = null) {}
}
