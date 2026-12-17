<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Support\FileStorage;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\FileUpload;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

final readonly class FileUploadComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): FileUpload
    {
        $storage = app(FileStorage::class);
        $uploadedMeta = [];

        return FileUpload::make('custom_fields.'.$field->code)
            ->placeholder(__('filaforms::admin.field_types.file_upload.placeholder'))
            ->disk($storage->disk())
            ->visibility('public')
            ->maxSize(10240)
            ->previewable(true)
            ->downloadable(true)
            ->openable(true)
            ->preserveFilenames(false)
            ->acceptedFileTypes([
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'image/jpeg',
                'image/png',
            ])
            ->saveUploadedFileUsing(function (BaseFileUpload $component, TemporaryUploadedFile $file) use ($storage, &$uploadedMeta): ?string {
                try {
                    if (! $file->exists()) {
                        return null;
                    }
                } catch (Throwable) {
                    return null;
                }

                /** @phpstan-ignore property.notFound */
                $form = $component->getLivewire()->formRecord;
                $extension = $file->guessExtension() ?: null;

                if ($extension === null) {
                    $mimeToExtension = [
                        'application/pdf' => 'pdf',
                        'application/msword' => 'doc',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                    ];

                    $extension = $mimeToExtension[$file->getMimeType()] ?? 'bin';
                }

                $directory = $form ? $storage->directory($form) : $storage->basePath();
                $filename = $storage->filename($extension);

                $path = $storage->put($directory, $filename, $file);

                $uploadedMeta = [
                    'key' => $form
                        ? sprintf('%s/%s', $form->id, $filename)
                        : $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                ];

                return $path;
            })
            // Filament keeps path strings from the browser as already stored files. A public
            // submission never edits a stored file, so only an upload from this request counts.
            ->mutateDehydratedStateUsing(function () use (&$uploadedMeta): ?array {
                return $uploadedMeta !== [] ? $uploadedMeta : null;
            });
    }
}
