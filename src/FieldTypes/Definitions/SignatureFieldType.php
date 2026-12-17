<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Contracts\FieldTypeCapabilities;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Enums\FieldTypeCapability;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Support\FileStorage;
use Filament\Forms\Components\ViewField;
use Filament\Infolists\Components\ImageEntry;
use Filament\Tables\Columns\ImageColumn;

class SignatureFieldType extends BaseFieldType implements FieldTypeCapabilities
{
    public function configure(): FieldSchema
    {
        return FieldSchema::text()
            ->key('signature')
            ->label(__('filaforms::admin.field_types.signature.label'))
            ->icon('heroicon-o-pencil-square')
            ->priority(450)
            ->searchable(false)
            ->sortable(false)
            ->availableValidationRules([ValidationRule::REQUIRED])
            ->formComponent(fn (FormFieldData $field): ViewField => $this->buildFormComponent($field))
            ->tableColumn(fn (FormFieldData $field): ImageColumn => $this->buildTableColumn($field))
            ->infolistEntry(fn (FormFieldData $field): ImageEntry => $this->buildInfolistEntry($field));
    }

    public function getSupportedCapabilities(): array
    {
        return [
            FieldTypeCapability::VALIDATION,
            FieldTypeCapability::PLACEHOLDER,
        ];
    }

    public function supportsCapability(FieldTypeCapability $capability): bool
    {
        return in_array($capability, $this->getSupportedCapabilities());
    }

    public function processSubmissionValue(mixed $value, Form $form, string $fieldCode): mixed
    {
        if (! is_string($value) || ! str_starts_with($value, 'data:image/')) {
            return $value;
        }

        if (! preg_match('/^data:image\/(\w+);base64,(.+)$/', $value, $matches)) {
            return $value;
        }

        $imageData = base64_decode($matches[2], true);

        if ($imageData === false) {
            return $value;
        }

        $imageInfo = @getimagesizefromstring($imageData);

        if ($imageInfo === false) {
            return $value;
        }

        $allowedTypes = [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP];

        if (! in_array($imageInfo[2], $allowedTypes, true)) {
            return $value;
        }

        if (strlen($imageData) > 512 * 1024) {
            return $value;
        }

        $storage = app(FileStorage::class);
        $extension = image_type_to_extension($imageInfo[2], false);
        $directory = $storage->directory($form);
        $filename = $storage->filename($extension);

        $storage->put($directory, $filename, $imageData);

        return [
            'key' => sprintf('%s/%s', $form->id, $filename),
            'original_name' => 'signature.'.$extension,
            'mime_type' => image_type_to_mime_type($imageInfo[2]),
        ];
    }

    private function resolveSignatureUrl(mixed $record, FormFieldData $field): ?string
    {
        $value = $record->data['custom_fields'][$field->code] ?? null;

        if ($value === null) {
            return null;
        }

        if (is_string($value) && str_starts_with($value, 'data:image/')) {
            return $value;
        }

        $storage = app(FileStorage::class);
        $file = $storage->resolve($value);

        if (! $file) {
            return null;
        }

        $path = $storage->fullPath($file['key'], $record->form_id);

        return $path === null ? null : $storage->url($path);
    }

    private function buildFormComponent(FormFieldData $field): ViewField
    {
        return ViewField::make('custom_fields.'.$field->code)
            ->label($field->label)
            ->view('filaforms::components.signature-pad')
            ->viewData([
                'canvasHeight' => 164,
                'penColor' => '#000000',
                'backgroundColor' => '#ffffff',
                'darkPenColor' => '#ffffff',
                'darkBackgroundColor' => '#242426',
                'strokeMinWidth' => 0.5,
                'strokeMaxWidth' => 2.5,
                'showClearButton' => false,
                'showUndoButton' => false,
                'confirmClear' => false,
                'placeholder' => $field->placeholder ?? __('filaforms::admin.field_types.signature.placeholder'),
            ]);
    }

    private function buildTableColumn(FormFieldData $field): ImageColumn
    {
        return ImageColumn::make($field->code)
            ->label($field->label)
            ->imageHeight(40)
            ->imageWidth(100)
            ->state(fn (mixed $record): ?string => $this->resolveSignatureUrl($record, $field));
    }

    private function buildInfolistEntry(FormFieldData $field): ImageEntry
    {
        return ImageEntry::make($field->code)
            ->label($field->label)
            ->imageHeight(80)
            ->imageWidth(200)
            ->state(fn (mixed $record): ?string => $this->resolveSignatureUrl($record, $field));
    }
}
