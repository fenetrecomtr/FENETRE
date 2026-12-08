<?php

namespace Tests\Contract\Support;

use RuntimeException;

/** İstemcinin bir cevabı reddetmesine yol açan sözleşme ihlali; mesaj ihlalin kısa adıdır. */
final class ContractViolation extends RuntimeException {}
