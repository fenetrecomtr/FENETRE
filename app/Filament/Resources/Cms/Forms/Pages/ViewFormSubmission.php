<?php

namespace App\Filament\Resources\Cms\Forms\Pages;

use App\Enums\Cms\SubmissionStatus;
use App\Filament\Resources\Cms\Forms\FormSubmissionResource;
use App\Models\Cms\FormSubmission;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/**
 * Form kaydı ayrıntısı. Yeni kayıt, yetkili biri açtığında "okundu" olur. Durum değişikliği `cms_forms.update`,
 * kişisel veriyi kalıcı silme `cms_forms.delete` iznine bağlıdır ve parola doğrulaması (sudo) ister.
 */
class ViewFormSubmission extends ViewRecord
{
    protected static string $resource = FormSubmissionResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $submission = $this->getRecord();

        if ($submission instanceof FormSubmission && $submission->getAttribute('status') === SubmissionStatus::New && Gate::allows('update', $submission)) {
            $this->markHandled($submission, SubmissionStatus::Read);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('changeStatus')
                ->label(__('cms_panel.forms.change_status'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->visible(fn (): bool => Gate::allows('update', $this->getRecord()))
                ->schema([
                    Select::make('status')
                        ->label(__('cms_panel.fields.status'))
                        ->options(collect(SubmissionStatus::cases())->mapWithKeys(fn (SubmissionStatus $status): array => [$status->value => $status->label()])->all())
                        ->required()
                        ->native(false),
                ])
                ->fillForm(fn (FormSubmission $record): array => ['status' => data_get($record->getAttribute('status'), 'value')])
                ->action(function (array $data): void {
                    abort_unless(Gate::allows('update', $this->getRecord()), 403);

                    $submission = $this->getRecord();

                    if ($submission instanceof FormSubmission) {
                        $this->markHandled($submission, SubmissionStatus::from($data['status']));
                    }

                    Notification::make()->success()->title(__('cms_panel.forms.status_changed'))->send();
                }),
            Action::make('erase')
                ->label(__('cms_panel.forms.erase'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => Gate::allows('delete', $this->getRecord()))
                ->modalHeading(__('cms_panel.forms.erase'))
                ->modalDescription(__('cms_panel.forms.erase_description'))
                ->requiresConfirmation()
                ->schema(SudoMode::fields())
                ->action(function (array $data) {
                    abort_unless(Gate::allows('delete', $this->getRecord()), 403);

                    if (! SudoMode::verify($data)) {
                        return;
                    }

                    // Önce yumuşak silme: kalıcı silme yeteneği (`forceDelete`) yalnız silinmiş kayıtta açılır.
                    $record = $this->getRecord();
                    $record->delete();
                    abort_unless(Gate::allows('forceDelete', $record), 403);
                    $record->forceDelete();
                    Notification::make()->success()->title(__('cms_panel.forms.erased'))->send();

                    return redirect(FormSubmissionResource::getUrl('index'));
                }),
        ];
    }

    private function markHandled(FormSubmission $submission, SubmissionStatus $status): void
    {
        $submission->forceFill([
            'status' => $status,
            'handled_by' => auth()->id(),
            'handled_at' => now(),
        ])->save();
    }
}
