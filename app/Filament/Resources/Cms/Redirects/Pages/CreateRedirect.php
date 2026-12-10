<?php

namespace App\Filament\Resources\Cms\Redirects\Pages;

use App\Filament\Resources\Cms\Concerns\ValidatesRedirectTarget;
use App\Filament\Resources\Cms\Redirects\RedirectResource;
use App\Models\Cms\Redirect;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateRedirect extends CreateRecord
{
    use ValidatesRedirectTarget;

    protected static string $resource = RedirectResource::class;

    /** 404 listesinden gelen "Yönlendirme Oluştur" bağlantısı kaynak yolu ve dili önceden doldurur. */
    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        $from = request()->query('from_path');
        $scope = request()->query('locale_scope');

        $prefill = [
            ...(is_string($from) ? ['from_path' => ltrim($from, '/')] : []),
            ...(is_string($scope) && ($scope === '*' || array_key_exists($scope, config('locales.supported'))) ? ['locale_scope' => $scope] : []),
        ];

        // Önce alan varsayılanları (kapsam, durum kodu, etkin) yüklenir; bağlantıdan gelen değerler üstüne yazılır.
        $this->form->fill();

        if ($prefill !== []) {
            $this->form->fill([...$this->data, ...$prefill]);
        }

        $this->callHook('afterFill');
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->withRedirectValidation(fn (): Model => Redirect::query()->create($data));
    }
}
