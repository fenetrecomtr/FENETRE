<?php

namespace App\Filament\Resources\Cms\Concerns;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Yönlendirme modelinin kayıt anındaki iş kuralı hatalarını (güvenli olmayan hedef, döngü, yinelenen kaynak yol)
 * form alanı doğrulama hatasına çevirir; kullanıcı ham istisna yerine ilgili alanın altında mesaj görür.
 */
trait ValidatesRedirectTarget
{
    /**
     * @template T
     *
     * @param  Closure(): T  $write
     * @return T
     */
    protected function withRedirectValidation(Closure $write): mixed
    {
        try {
            return $write();
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['data.to_url' => $exception->getMessage()]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['data.from_path' => __('cms_panel.redirects.duplicate')]);
        }
    }
}
