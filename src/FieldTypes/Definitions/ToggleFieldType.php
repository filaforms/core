<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Components\Forms\ToggleComponent;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;

/**
 * Field type definition for Toggle fields.
 */
class ToggleFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::boolean()
            ->key('toggle')
            ->label(__('filaforms::admin.field_types.toggle.label'))
            ->icon('mdi-toggle-switch')
            ->formComponent(ToggleComponent::class)
            ->priority(52)
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::BOOLEAN,
            ]);
    }
}
