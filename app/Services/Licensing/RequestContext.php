<?php

namespace App\Services\Licensing;

use App\Services\Licensing\Release\ReleaseVersion;
use Illuminate\Http\Request;

/** Bir lisans API çağrısının servislere taşınan bağlamı (istek kimliği, istemci IP'si, isteğe bağlı alanlar). */
final readonly class RequestContext
{
    /** Ara katmanın istek niteliğine yazdığı istek kimliği (ULID). */
    public const REQUEST_ID_ATTRIBUTE = 'license.request_id';

    public function __construct(
        public string $requestId,
        public string $ip,
        public ?string $userAgent = null,
        public ?string $nonce = null,
        public ?string $clientVersion = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $nonce = $request->input('nonce');
        $version = $request->input('version');

        return new self(
            requestId: (string) $request->attributes->get(self::REQUEST_ID_ATTRIBUTE),
            ip: $request->ip() ?? '0.0.0.0',
            userAgent: LogText::clean($request->userAgent(), 255),
            nonce: is_string($nonce) && $nonce !== '' ? $nonce : null,
            clientVersion: is_string($version) && ReleaseVersion::isValid($version) ? $version : null,
        );
    }
}
