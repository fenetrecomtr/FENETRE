<?php

namespace App\Filament\Resources\Cms\Redirects\Pages;

use App\Filament\Resources\Cms\Concerns\ValidatesRedirectTarget;
use App\Filament\Resources\Cms\Redirects\RedirectResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditRedirect extends EditRecord
{
    use ValidatesRedirectTarget;

    protected static string $resource = RedirectResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return $this->withRedirectValidation(function () use ($record, $data): Model {
            $record->update($data);

            return $record;
        });
    }
}
