<?php

namespace App\Filament\Resources\Comms\Templates\Pages;

use App\Filament\Resources\Comms\Templates\Actions\TemplateActions;
use App\Filament\Resources\Comms\Templates\CommsTemplateResource;
use App\Filament\Resources\Concerns\FillsTranslations;
use App\Filament\Support\PanelUser;
use App\Models\Comms\CommsTemplate;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;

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
            $locked = CommsTemplate::query()->lockForUpdate()->findOrFail((int) $record->getKey());

            if ((int) ($data['version'] ?? 0) !== $locked->version) {
                Notification::make()->danger()->title(__('comms_panel.templates.validation.version_conflict'))->send();
                $this->halt();
            }

            unset($data['version']);

            if ($locked->mustStayActive()) {
                $data['is_active'] = true;
            }

            $locked->fill($data);

            $contentChanged = $locked->isDirty($locked->translatable);

            if ($contentChanged) {
                $locked->version++;
                $locked->customized_at = now();
            }

            $locked->save();

            if ($contentChanged) {
                $locked->recordVersion(PanelUser::id(), 'edit');
            }

            // Form sürümü bayat kalmasın: sayfa kaydı ve form durumu güncel satırdan yenilenir.
            $this->record = $locked;

            return $locked;
        });
    }

    /** Sürüme dönüş veya varsayılana sıfırlama sonrası kayıt ve form güncel içerikten yeniden doldurulur. */
    #[On('refreshForm')]
    public function reloadFromDatabase(): void
    {
        $this->getRecord()->refresh();
        $this->fillForm();
    }

    protected function afterSave(): void
    {
        $this->refreshFormData(['version']);
    }
}
