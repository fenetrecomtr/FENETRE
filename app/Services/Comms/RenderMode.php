<?php

namespace App\Services\Comms;

/** Değişken değerlerinin yerleştirileceği bağlam: HTML'de kaçışlanır, düz metinde etiketler atılır. */
enum RenderMode
{
    case Html;
    case Plain;
}
