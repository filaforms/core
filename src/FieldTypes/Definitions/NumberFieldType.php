<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Components\Forms\NumberComponent;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;

/**
 * Field type definition for numeric input fields.
 */
class NumberFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::numeric()
            ->key('number')
            ->label(__('filaforms::admin.field_types.number.label'))
            ->icon('mdi-numeric')
            ->formComponent(NumberComponent::class)
            ->priority(20)
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::NUMERIC,
                ValidationRule::INTEGER,
                ValidationRule::MIN,
                ValidationRule::MAX,
                ValidationRule::BETWEEN,
            ]);
    }
}
