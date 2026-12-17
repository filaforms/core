<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Contracts\FieldTypeCapabilities;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Enums\FieldTypeCapability;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;
use Filament\Forms\Components\ViewField;

/**
 * Section Divider field type for visual form organization
 * Renders as a horizontal divider with optional text label
 */
class SectionDividerFieldType extends BaseFieldType implements FieldTypeCapabilities
{
    public function configure(): FieldSchema
    {
        return FieldSchema::text()
            ->key('section-divider')
            ->label(__('filaforms::admin.field_types.section_divider.label'))
            ->icon('heroicon-o-minus')
            ->priority(800) // Lower priority to appear at end of list
            ->formComponent(function (FormFieldData $field): ViewField {
                // Get placeholder from field data
                $text = $field->placeholder ?? '';

                return ViewField::make($field->code)
                    ->view('filaforms::components.section-divider')
                    ->viewData(['text' => $text]);
            });
    }

    // Fila Forms Capability System
    public function getSupportedCapabilities(): array
    {
        return [
            FieldTypeCapability::PLACEHOLDER,
        ];
    }

    public function supportsCapability(FieldTypeCapability $capability): bool
    {
        return in_array($capability, $this->getSupportedCapabilities());
    }
}
