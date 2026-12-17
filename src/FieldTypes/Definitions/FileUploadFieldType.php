<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Components\Forms\FileUploadComponent;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;
use FilaForms\Core\Support\FileStorage;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;

class FileUploadFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::string()
            ->key('file-upload')
            ->label(__('filaforms::admin.field_types.file_upload.label'))
            ->icon('heroicon-o-paper-clip')
            ->formComponent(FileUploadComponent::class)
            ->priority(17)
            ->searchable()
            ->defaultValidationRules([ValidationRule::FILE])
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::FILE,
                ValidationRule::MIMES,
                ValidationRule::MAX,
            ])
            ->tableColumn(fn (FormFieldData $field): TextColumn => $this->buildTableColumn($field))
            ->infolistEntry(fn (FormFieldData $field): TextEntry => $this->buildInfolistEntry($field));
    }

    private function resolveFile(mixed $record, FormFieldData $field): ?array
    {
        $value = $record->data['custom_fields'][$field->code] ?? null;

        return app(FileStorage::class)->resolve($value);
    }

    private function resolveDownloadUrl(mixed $record, FormFieldData $field): ?string
    {
        $file = $this->resolveFile($record, $field);

        if (! $file) {
            return null;
        }

        $storage = app(FileStorage::class);
        $path = $storage->fullPath($file['key'], $record->form_id);

        return $path === null ? null : $storage->temporaryUrl($path, $file['original_name']);
    }

    private function buildTableColumn(FormFieldData $field): TextColumn
    {
        return TextColumn::make($field->code)
            ->label($field->label)
            ->icon('heroicon-o-arrow-down-tray')
            ->state(fn (mixed $record): ?string => $this->resolveFile($record, $field)['original_name'] ?? null)
            ->url(fn (mixed $record): ?string => $this->resolveDownloadUrl($record, $field))
            ->openUrlInNewTab();
    }

    private function buildInfolistEntry(FormFieldData $field): TextEntry
    {
        return TextEntry::make($field->code)
            ->label($field->label)
            ->icon('heroicon-o-arrow-down-tray')
            ->state(fn (mixed $record): ?string => $this->resolveFile($record, $field)['original_name'] ?? null)
            ->url(fn (mixed $record): ?string => $this->resolveDownloadUrl($record, $field))
            ->openUrlInNewTab();
    }
}
