<?php

namespace App\Services\Comms\Drivers;

use App\Enums\Comms\MessageEventType;
use App\Services\Comms\Transport\DeliveryReport;
use App\Services\Comms\Transport\SmsFailure;
use App\Services\Comms\Transport\SmsMessage;
use App\Services\Comms\Transport\SmsResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * NetGSM REST v2 sürücüsü (Http istemcisi; SDK yok). Kimlik bilgisi HTTP Basic ile gider, hiçbir hata iletisine/günlüğe yazılmaz.
 * Gönderim yanıtı `code` alanıyla sınıflanır: 00/01/02 kabul; 30/40/50/51/70 yapılandırma/numara kaynaklı kalıcı hata;
 * 20 (uzun metin) ve 85 (mükerrer) kalıcı; diğerleri (ağ, 80 limit, 100 sistem) geçici sayılır.
 * NetGSM teslim raporunu itmez; rapor `fetchReports` ile çekilir.
 */
class NetgsmGateway extends HttpSmsGateway
{
    private const BASE_URL = 'https://api.netgsm.com.tr';

    /** Gönderimi kabul edilmiş yanıt kodları. */
    private const ACCEPTED = ['00', '01', '02'];

    /** Yeniden denemenin işe yaramayacağı kodlar. */
    private const PERMANENT = ['20', '30', '40', '50', '51', '70', '85'];

    /** Rapor durum kodu -> olay (null = henüz sonuç yok). */
    private const REPORT_STATUS = [
        0 => null,
        1 => MessageEventType::Delivered,
        2 => MessageEventType::Failed,
        3 => MessageEventType::Failed,
        4 => MessageEventType::Failed,
        11 => MessageEventType::Failed,
        12 => MessageEventType::Failed,
        13 => MessageEventType::Failed,
        14 => MessageEventType::Failed,
    ];

    /** @param  array{usercode?: string|null, password?: string|null, header?: string|null}  $credentials */
    public function __construct(private readonly array $credentials) {}

    /** Ayarlardan/ortamdan (`comms.sms.netgsm`) kurar. */
    public static function fromConfig(): self
    {
        return new self((array) config('comms.sms.netgsm'));
    }

    public function name(): string
    {
        return 'netgsm';
    }

    public function send(SmsMessage $message): SmsResult
    {
        $missing = $this->validateConfiguration();

        if ($missing !== []) {
            return SmsResult::permanentFailure($this->name(), implode("\n", $missing));
        }

        try {
            $response = $this->authenticated()->post(self::BASE_URL.'/sms/rest/v2/send', [
                'msgheader' => $this->credentials['header'] ?? '',
                'messages' => [['msg' => $message->text, 'no' => $this->recipient($message->to)]],
                'encoding' => $message->encoding === 'ucs2' ? 'TR' : '',
            ]);
        } catch (ConnectionException $exception) {
            return SmsResult::temporaryFailure($this->name(), SmsFailure::encode(SmsFailure::CONNECTION, ['provider' => 'NetGSM', 'detail' => $exception->getMessage()]));
        }

        return $this->interpretSend($response);
    }

    public function fetchReports(array $providerIds): array
    {
        if ($providerIds === [] || $this->validateConfiguration() !== []) {
            return [];
        }

        try {
            $response = $this->authenticated()->post(self::BASE_URL.'/sms/rest/v2/report', ['jobids' => $providerIds]);
        } catch (ConnectionException) {
            return [];
        }

        if (! $response->successful() || ! in_array((string) $response->json('code'), self::ACCEPTED, true)) {
            return [];
        }

        $reports = [];

        foreach ((array) $response->json('jobs', []) as $job) {
            $type = self::REPORT_STATUS[(int) ($job['status'] ?? 0)] ?? null;

            if ($type === null || ! isset($job['jobid'])) {
                continue;
            }

            $reports[] = new DeliveryReport(
                providerMessageId: (string) $job['jobid'],
                type: $type,
                providerEventId: 'netgsm-'.$job['jobid'].'-'.$type->value,
                detail: isset($job['status']) ? 'netgsm_status_'.$job['status'] : null,
            );
        }

        return $reports;
    }

    public function balance(): ?string
    {
        if ($this->validateConfiguration() !== []) {
            return null;
        }

        try {
            $response = $this->authenticated()->post(self::BASE_URL.'/balance', ['stip' => 2]);
        } catch (ConnectionException) {
            return null;
        }

        $balance = $response->json('balance');

        return is_numeric($balance) ? (string) $balance : null;
    }

    public function validateConfiguration(): array
    {
        $problems = [];

        foreach (['usercode', 'password', 'header'] as $key) {
            if (blank($this->credentials[$key] ?? null)) {
                $problems[] = SmsFailure::encode(SmsFailure::MISSING_SETTING, ['provider' => 'NetGSM', 'setting' => $key]);
            }
        }

        return $problems;
    }

    private function authenticated(): PendingRequest
    {
        return $this->http()->withBasicAuth((string) ($this->credentials['usercode'] ?? ''), (string) ($this->credentials['password'] ?? ''));
    }

    private function interpretSend(Response $response): SmsResult
    {
        $code = (string) $response->json('code', '');

        if ($response->successful() && in_array($code, self::ACCEPTED, true)) {
            return SmsResult::accepted($this->name(), (string) $response->json('jobid'), $code);
        }

        if ($response->clientError() && $response->status() !== 429 || in_array($code, self::PERMANENT, true)) {
            return SmsResult::permanentFailure($this->name(), SmsFailure::encode(SmsFailure::REJECTED, ['provider' => 'NetGSM', 'code' => $code ?: (string) $response->status()]), $code ?: null);
        }

        return SmsResult::temporaryFailure($this->name(), SmsFailure::encode(SmsFailure::TEMPORARY, ['provider' => 'NetGSM', 'code' => $code ?: (string) $response->status()]), $code ?: null);
    }

    /** NetGSM Türkiye numaralarını 10 haneli ulusal biçimde, yurt dışını `00` önekli bekler. */
    private function recipient(string $e164): string
    {
        $digits = ltrim($e164, '+');

        return str_starts_with($digits, '90') && strlen($digits) === 12 ? substr($digits, 2) : '00'.$digits;
    }
}
