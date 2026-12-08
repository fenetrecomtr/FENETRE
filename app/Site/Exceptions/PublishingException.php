<?php

namespace App\Site\Exceptions;

use RuntimeException;

/** İçerik yayımlanamaz: eksik ya da geçersiz alanlar var. */
final class PublishingException extends RuntimeException
{
    /** @param  list<string>  $reasons  Kullanıcıya gösterilecek gerekçeler (arayüz dilinde). */
    public function __construct(public readonly array $reasons)
    {
        parent::__construct(implode(' ', $reasons));
    }
}
