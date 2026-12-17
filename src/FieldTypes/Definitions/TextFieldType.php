<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Components\Forms\TextInputComponent;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;

/**
 * Field type definition for standard text input fields.
 */
class TextFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::text()
            ->key('text')
            ->label(__('filaforms::admin.field_types.text.label'))
            ->icon('mdi-form-textbox')
            ->formComponent(TextInputComponent::class)
            ->priority(10)
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::MIN,
                ValidationRule::MAX,
                ValidationRule::ALPHA,
                ValidationRule::ALPHA_NUM,
                ValidationRule::ALPHA_DASH,
                ValidationRule::EMAIL,
                ValidationRule::STARTS_WITH,
                ValidationRule::ENDS_WITH,
            ]);
    }
}
