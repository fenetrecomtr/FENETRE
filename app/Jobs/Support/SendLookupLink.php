<?php

namespace App\Jobs\Support;

use App\Services\Support\Portal\TicketLookupService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * "Taleplerimi bul" bağlantısını kuyrukta gönderir. Form her adres için aynı işi kuyruğa attığından, yanıt süresi
 * adresin sistemde kayıtlı olup olmadığına göre değişmez (zamanlama oracle'ı yok).
 */
class SendLookupLink implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public readonly string $email, public readonly string $locale)
    {
        $this->onQueue('default');
    }

    public function handle(TicketLookupService $lookup): void
    {
        $lookup->request($this->email, $this->locale);
    }
}
