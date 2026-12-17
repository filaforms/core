<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Components\Forms\PhoneComponent;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;

/**
 * Field type definition for phone number input fields.
 */
class PhoneFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::string()
            ->key('phone')
            ->label(__('filaforms::admin.field_types.phone.label'))
            ->icon('heroicon-o-phone')
            ->formComponent(PhoneComponent::class)
            ->priority(16)
            ->searchable()
            ->sortable()
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::MIN,
                ValidationRule::MAX,
                ValidationRule::REGEX,
                ValidationRule::STARTS_WITH,
            ]);
    }
}
