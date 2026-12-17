<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Components\Forms\ColorPickerComponent;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;

/**
 * Field type definition for Color Picker fields.
 */
class ColorPickerFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::text()
            ->key('color-picker')
            ->label(__('filaforms::admin.field_types.color_picker.label'))
            ->icon('mdi-palette')
            ->formComponent(ColorPickerComponent::class)
            ->priority(90)
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::STARTS_WITH,
            ]);
    }
}
