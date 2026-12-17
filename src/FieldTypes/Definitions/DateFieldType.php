<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Components\Forms\DateComponent;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;

/**
 * Field type definition for Date fields.
 */
class DateFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::date()
            ->key('date')
            ->label(__('filaforms::admin.field_types.date.label'))
            ->icon('mdi-calendar')
            ->formComponent(DateComponent::class)
            ->priority(30)
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::AFTER,
                ValidationRule::AFTER_OR_EQUAL,
                ValidationRule::BEFORE,
                ValidationRule::BEFORE_OR_EQUAL,
            ]);
    }
}
