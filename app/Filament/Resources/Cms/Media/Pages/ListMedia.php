<?php

namespace App\Filament\Resources\Cms\Media\Pages;

use App\Filament\Forms\Cms\MediaPicker;
use App\Filament\Resources\Cms\Media\MediaResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ListMedia extends ListRecords
{
    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')
                ->label(__('cms_panel.media.upload'))
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->visible(fn (): bool => Gate::allows('create', Media::class))
                ->schema(MediaPicker::uploadForm())
                ->action(function (array $data): void {
                    try {
                        MediaPicker::upload($data);
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title(__('cms_panel.media.uploaded'))->send();
                }),
            Action::make('uploadDocument')
                ->label(__('cms_panel.media.upload_document'))
                ->icon(Heroicon::OutlinedDocumentArrowUp)
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('create', Media::class))
                ->schema(MediaPicker::uploadForm(documents: true))
                ->action(function (array $data): void {
                    try {
                        MediaPicker::upload($data, documents: true);
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title(__('cms_panel.media.uploaded'))->send();
                }),
        ];
    }
}
