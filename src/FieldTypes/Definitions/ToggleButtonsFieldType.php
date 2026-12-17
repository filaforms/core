<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Components\Forms\ToggleButtonsComponent;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;

/**
 * Field type definition for Toggle Buttons fields.
 */
class ToggleButtonsFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::singleChoice()
            ->key('toggle-buttons')
            ->label(__('filaforms::admin.field_types.toggle_buttons.label'))
            ->icon('mdi-toggle-switch-off-outline')
            ->formComponent(ToggleButtonsComponent::class)
            ->priority(53)
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::IN,
                ValidationRule::NOT_IN,
            ])
            ->filterable();
    }
}
