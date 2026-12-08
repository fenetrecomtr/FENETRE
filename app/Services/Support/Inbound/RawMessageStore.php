<?php

namespace App\Services\Support\Inbound;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Ham iletiyi (.eml) özel `support_raw` diskine yazar; yol `yıl/ay/ULID.eml` biçimindedir, istemci adı kullanılmaz. */
class RawMessageStore
{
    public function put(string $raw): string
    {
        $path = now()->format('Y/m').'/'.Str::lower((string) Str::ulid()).'.eml';

        Storage::disk((string) config('support.raw_disk'))->put($path, $raw);

        return $path;
    }
}
