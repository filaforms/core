<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Components\Forms\CheckboxListComponent;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;

/**
 * Field type definition for Checkbox List fields.
 */
class CheckboxListFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::multiChoice()
            ->key('checkbox-list')
            ->label(__('filaforms::admin.field_types.checkbox_list.label'))
            ->icon('mdi-checkbox-multiple-marked')
            ->formComponent(CheckboxListComponent::class)
            ->priority(55)
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::MIN,
                ValidationRule::MAX,
            ])
            ->filterable();
    }
}
