<?php

namespace App\Services\Ops\Deploy;

use RuntimeException;

/** Dağıtım işlemleri (sürüm geçişi, paketleme, kayıt) iş kuralı hatası. */
class DeployException extends RuntimeException {}
