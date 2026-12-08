<?php

namespace App\Filament\Resources\Comms\Templates\Pages;

use App\Filament\Resources\Comms\Templates\Actions\TemplateActions;
use App\Filament\Resources\Comms\Templates\CommsTemplateResource;
use App\Filament\Resources\Concerns\FillsTranslations;
use App\Models\Comms\CommsTemplate;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Şablon düzenleme. Kayıt tek işlemde yapılır: içerik değiştiyse sürüm artar, "özelleştirildi" işaretlenir ve
 * önceki/yeni içerik salt-ekleme sürüm tablosuna yazılır. Aynı şablonu iki kişi eşzamanlı düzenlerse
 * (formda taşınan sürüm numarası farklıysa) ikinci kayıt reddedilir.
 */
class EditCommsTemplate extends EditRecord
{
    use FillsTranslations;

    protected static string $resource = CommsTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [TemplateActions::preview(), TemplateActions::testSend(), TemplateActions::reset()];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof CommsTemplate) {
            return $record;
        }

        return DB::transaction(function () use ($record, $data): CommsTemplate {
            $locked = CommsTemplate::query()->lockForUpdate()->findOrFail($record->getKey());

            if ((int) ($data['version'] ?? 0) !== $locked->version) {
                Notification::make()->danger()->title(__('comms_panel.templates.validation.version_conflict'))->send();
                $this->halt();
            }

            unset($data['version']);
            $locked->fill($data);

            $contentChanged = $locked->isDirty($locked->translatable);

            if ($contentChanged) {
                $locked->version++;
                $locked->customized_at = now();
            }

            $locked->save();

            if ($contentChanged) {
                $locked->recordVersion(auth()->id(), 'edit');
            }

            return $locked;
        });
    }
}
