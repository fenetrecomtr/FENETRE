<?php

namespace App\Services\Ops\Health;

/**
 * Sağlık denetimi sözleşmesi. Her denetim tek bir kaygıyı ölçer, yan etkisi yoktur (geçici yazma-okuma
 * denemeleri hariç) ve kendi zaman aşımını uygular. İstisna fırlatırsa `HealthRunner` bunu `check_failed` yapar.
 */
interface HealthCheck
{
    public function key(): HealthCheckKey;

    public function run(): HealthResult;
}
