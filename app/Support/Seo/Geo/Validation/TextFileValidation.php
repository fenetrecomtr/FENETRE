<?php

namespace App\Support\Seo\Geo\Validation;

/** Doğrulama sonucu: hatalar kaydı engeller, uyarılar yalnızca bilgi verir. */
final readonly class TextFileValidation
{
    /**
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    public function __construct(
        public array $errors = [],
        public array $warnings = [],
    ) {}

    public function passes(): bool
    {
        return $this->errors === [];
    }
}
