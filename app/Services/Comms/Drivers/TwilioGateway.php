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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Twilio Programmable Messaging sürücüsü (REST + `Http` istemcisi; SDK yok). Yurt dışı numaralar için ikinci SMS sağlayıcısıdır.
 *
 * Kimlik: HTTP Basic (Account SID + Auth Token); jeton hiçbir hata iletisine/günlüğe yazılmaz. Gönderen (`from`) bir numara
 * ya da `MG` ile başlayan Messaging Service SID olabilir. Teslim raporu `StatusCallback` ile bize itilir; çağrı
 * `X-Twilio-Signature` (HMAC-SHA1: tam adres + alfabetik sıralı POST alanları) ile doğrulanır, imzasız çağrı kabul edilmez.
 * Hata sınıflaması: istek/numara/izin kaynaklı 4xx kalıcı; 429 ve 5xx ile ağ hataları geçici.
 */
class TwilioGateway extends HttpSmsGateway
{
    private const BASE_URL = 'https://api.twilio.com/2010-04-01/Accounts';

    /** Yeniden denemenin işe yaramayacağı Twilio hata kodları (geçersiz numara, abonelik iptali, izin, kimlik). */
    private const PERMANENT_CODES = ['20003', '21211', '21408', '21610', '21612', '21614', '21617', '21606', '21266'];

    /** Teslim durumu -> mesaj olayı. Ara durumlar (`queued`, `sending`) ertelenmiş sayılır. */
    private const STATUS_EVENTS = [
        'accepted' => MessageEventType::Deferred,
        'scheduled' => MessageEventType::Deferred,
        'queued' => MessageEventType::Deferred,
        'sending' => MessageEventType::Deferred,
        'sent' => MessageEventType::Sent,
        'delivered' => MessageEventType::Delivered,
        'read' => MessageEventType::Delivered,
        'undelivered' => MessageEventType::Failed,
        'failed' => MessageEventType::Failed,
        'canceled' => MessageEventType::Failed,
    ];

    /** @param  array{account_sid?: string|null, password?: string|null, from?: string|null}  $credentials  `password` = Auth Token */
    public function __construct(private readonly array $credentials) {}

    /** Ayarlardan/ortamdan (`comms.sms.twilio`) kurar. */
    public static function fromConfig(): self
    {
        return new self((array) config('comms.sms.twilio'));
    }

    public function name(): string
    {
        return 'twilio';
    }

    public function supportsPush(): bool
    {
        return true;
    }

    public function send(SmsMessage $message): SmsResult
    {
        $missing = $this->validateConfiguration();

        if ($missing !== []) {
            return SmsResult::permanentFailure($this->name(), implode("\n", $missing));
        }

        $from = (string) ($this->credentials['from'] ?? '');

        try {
            $response = $this->authenticated()->post($this->accountUrl('Messages.json'), array_filter([
                'To' => $message->to,
                'Body' => $message->text,
                'StatusCallback' => self::callbackUrl(),
                str_starts_with($from, 'MG') ? 'MessagingServiceSid' : 'From' => $from,
            ]));
        } catch (ConnectionException $exception) {
            return SmsResult::temporaryFailure($this->name(), SmsFailure::encode(SmsFailure::CONNECTION, ['provider' => 'Twilio', 'detail' => $exception->getMessage()]));
        }

        return $this->interpretSend($response);
    }

    /** Twilio durum çağrısı: imza geçerliyse rapora, değilse null. */
    public function parseCallback(Request $request): ?DeliveryReport
    {
        if (! $this->signatureValid($request)) {
            return null;
        }

        $sid = (string) $request->input('MessageSid', $request->input('SmsSid', ''));
        $status = strtolower((string) $request->input('MessageStatus', $request->input('SmsStatus', '')));
        $type = self::STATUS_EVENTS[$status] ?? null;

        if ($sid === '' || $type === null) {
            return null;
        }

        $error = (string) $request->input('ErrorCode', '');

        return new DeliveryReport(
            providerMessageId: $sid,
            type: $type,
            providerEventId: 'twilio-'.$sid.'-'.$status,
            detail: $error !== '' ? 'twilio_error_'.$error : null,
        );
    }

    public function balance(): ?string
    {
        if ($this->validateConfiguration() !== []) {
            return null;
        }

        try {
            $response = $this->authenticated()->get($this->accountUrl('Balance.json'));
        } catch (ConnectionException) {
            return null;
        }

        $balance = $response->json('balance');

        return $response->successful() && is_numeric($balance) ? (string) $balance : null;
    }

    public function validateConfiguration(): array
    {
        $problems = [];

        foreach (['account_sid', 'password', 'from'] as $key) {
            if (blank($this->credentials[$key] ?? null)) {
                $problems[] = SmsFailure::encode(SmsFailure::MISSING_SETTING, ['provider' => 'Twilio', 'setting' => $key]);
            }
        }

        return $problems;
    }

    /** Durum çağrısının adresi: gönderimde `StatusCallback` olarak verilir ve imza doğrulamasında aynen kullanılır. */
    public static function callbackUrl(): string
    {
        return route('hooks.comms.sms', ['driver' => 'twilio']);
    }

    /** İmza: `base64(HMAC-SHA1(token, adres + anahtar-sıralı alan adı+değer çiftleri))`. */
    private function signatureValid(Request $request): bool
    {
        $token = (string) ($this->credentials['password'] ?? '');
        $header = (string) $request->header('X-Twilio-Signature');

        if ($token === '' || $header === '') {
            return false;
        }

        $fields = array_filter($request->post(), is_scalar(...));
        ksort($fields);

        $payload = self::callbackUrl();

        foreach ($fields as $key => $value) {
            $payload .= $key.$value;
        }

        return hash_equals(base64_encode(hash_hmac('sha1', $payload, $token, true)), $header);
    }

    protected function http(): PendingRequest
    {
        return Http::asForm()->acceptJson()->timeout(self::TIMEOUT_SECONDS)->connectTimeout(5);
    }

    private function authenticated(): PendingRequest
    {
        return $this->http()->withBasicAuth((string) ($this->credentials['account_sid'] ?? ''), (string) ($this->credentials['password'] ?? ''));
    }

    private function accountUrl(string $path): string
    {
        return self::BASE_URL.'/'.rawurlencode((string) ($this->credentials['account_sid'] ?? '')).'/'.$path;
    }

    private function interpretSend(Response $response): SmsResult
    {
        $sid = (string) $response->json('sid', '');

        if ($response->successful() && $sid !== '') {
            return SmsResult::accepted($this->name(), $sid, (string) $response->json('status'));
        }

        $code = (string) $response->json('code', '');
        $reported = $code !== '' ? $code : (string) $response->status();

        if (in_array($code, self::PERMANENT_CODES, true) || ($response->clientError() && $response->status() !== 429)) {
            return SmsResult::permanentFailure($this->name(), SmsFailure::encode(SmsFailure::REJECTED, ['provider' => 'Twilio', 'code' => $reported]), $code !== '' ? $code : null);
        }

        return SmsResult::temporaryFailure($this->name(), SmsFailure::encode(SmsFailure::TEMPORARY, ['provider' => 'Twilio', 'code' => $reported]), $code !== '' ? $code : null);
    }
}
