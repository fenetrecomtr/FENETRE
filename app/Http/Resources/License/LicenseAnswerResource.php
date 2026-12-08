<?php

namespace App\Http\Resources\License;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * İmzalı cevap zarfı: `{"payload": "<JSON metni>", "signature": "<base64>"}`. İstemci yükü olduğu gibi
 * (metin olarak) doğrular; bu yüzden zarf sarmalanmaz ve yük metni yeniden kodlanmaz.
 *
 * @property array{payload: string, signature: string} $resource
 */
final class LicenseAnswerResource extends JsonResource
{
    /** Zarf `data` anahtarıyla sarılmaz (istemci sözleşmesi). */
    public static $wrap = null;

    /** @return array{payload: string, signature: string} */
    public function toArray(Request $request): array
    {
        return [
            'payload' => $this->resource['payload'],
            'signature' => $this->resource['signature'],
        ];
    }
}
