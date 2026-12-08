<?php

namespace App\Services\Billing\Subscriptions;

use RuntimeException;

/** Deneme başlatılamaz: planda deneme yok, müşteri/vergi no/e-posta daha önce deneme kullanmış ya da fiyat tanımsız. */
final class TrialRejected extends RuntimeException {}
