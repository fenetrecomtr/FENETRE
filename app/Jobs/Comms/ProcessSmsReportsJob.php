<?php

namespace App\Jobs\Comms;

use App\Services\Comms\Sms\SmsReportProcessor;
use App\Services\Comms\Transport\DeliveryReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Doğrulanmış SMS teslim raporlarını `webhooks` kuyruğunda mesaj durumuna işler (idempotent). */
class ProcessSmsReportsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 900];

    /** @param  list<DeliveryReport>  $reports */
    public function __construct(public readonly string $driver, public readonly array $reports)
    {
        $this->onQueue((string) config('comms.queues.webhooks'));
    }

    public function handle(SmsReportProcessor $processor): void
    {
        $processor->process($this->driver, $this->reports);
    }
}
