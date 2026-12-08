<?php

namespace App\Services\Comms\Sms;

use App\Enums\Comms\MessageChannel;
use App\Services\Comms\Drivers\InboundEventLedger;
use App\Services\Comms\Drivers\OutboundMessageLocator;
use App\Services\Comms\MessageStatusRecorder;
use App\Services\Comms\Transport\DeliveryReport;

/**
 * SMS teslim raporlarını (itilen webhook ya da çekilen rapor) mesaj durumuna işler. Aynı sağlayıcı olayı ikinci
 * kez gelirse defter tarafından yinelenen sayılır ve hiçbir etki yaratmaz.
 */
class SmsReportProcessor
{
    public function __construct(
        private readonly InboundEventLedger $ledger,
        private readonly OutboundMessageLocator $locator,
        private readonly MessageStatusRecorder $recorder,
    ) {}

    /**
     * @param  list<DeliveryReport>  $reports
     * @return array{processed: int, ignored: int, duplicate: int}
     */
    public function process(string $driver, array $reports): array
    {
        $counts = ['processed' => 0, 'ignored' => 0, 'duplicate' => 0];

        foreach ($reports as $report) {
            $eventId = $report->providerEventId ?? $report->providerMessageId.'-'.$report->type->value;
            $row = $this->ledger->claim($driver, $eventId, (string) json_encode($report));

            if ($row === null) {
                $counts['duplicate']++;

                continue;
            }

            $message = $this->locator->find(MessageChannel::Sms, null, $report->providerMessageId);
            $recorded = $message !== null && $this->recorder->record($message, $report->type, $driver.':'.$eventId, $report->detail, [], $report->occurredAt);
            $result = $recorded ? InboundEventLedger::PROCESSED : InboundEventLedger::IGNORED;

            $this->ledger->complete($row, $result);
            $counts[$result]++;
        }

        return $counts;
    }
}
