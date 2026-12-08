<?php

namespace App\Site\Exceptions;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/** İçerik, düzenleme formu açıldıktan sonra başka biri tarafından değiştirildi (iyimser kilit çakışması). */
final class StaleContentException extends RuntimeException
{
    public function __construct(public readonly Model $content, public readonly int $expectedLockVersion)
    {
        parent::__construct(__('cms.errors.stale_content'));
    }
}
