<?php

namespace App\Models\Support;

use Illuminate\Database\Eloquent\Model;

/** Yıl başına son talep numarası (boşluksuz numaralandırma için kilitlenerek artırılır). */
class TicketCounter extends Model
{
    protected $table = 'support_ticket_counters';

    protected $primaryKey = 'year';

    public $incrementing = false;

    public $timestamps = false;
}
