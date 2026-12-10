<?php

namespace App\Support\Seo\Geo\Validation;

use App\Models\SeoTextFile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/** Özel metin dosyası yolu: güvenli karakterler, .txt uzantısı, ayrılmış yol ve yinelenen kayıt yasağı. */
final class TextFilePathRule implements ValidationRule
{
    public function __construct(private readonly ?int $ignoreId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $path = is_string($value) ? $value : '';

        if (! preg_match('/\A[a-z0-9][a-z0-9._\-\/]{0,120}\.txt\z/D', $path) || str_contains($path, '..') || str_contains($path, '//') || str_contains($path, '.php')) {
            $fail(__('seo.validation.path.format'));

            return;
        }

        if (in_array($path, config('seo.reserved_paths'), true) || Str::startsWith($path, config('seo.reserved_prefixes'))) {
            $fail(__('seo.validation.path.reserved'));

            return;
        }

        $taken = SeoTextFile::query()->where('path', $path)->when($this->ignoreId, fn ($query) => $query->whereKeyNot($this->ignoreId))->exists();

        if ($taken) {
            $fail(__('seo.validation.path.taken'));
        }
    }
}
