<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Components\Forms\CheckboxComponent;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;

/**
 * Field type definition for Checkbox fields.
 */
class CheckboxFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::boolean()
            ->key('checkbox')
            ->label(__('filaforms::admin.field_types.checkbox.label'))
            ->icon('mdi-checkbox-marked')
            ->formComponent(CheckboxComponent::class)
            ->priority(50)
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::BOOLEAN,
            ]);
    }
}
