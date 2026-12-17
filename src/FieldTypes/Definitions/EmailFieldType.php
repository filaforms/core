<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Components\Forms\EmailComponent;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;

/**
 * Field type definition for email input fields.
 */
class EmailFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::string()
            ->key('email')
            ->label(__('filaforms::admin.field_types.email.label'))
            ->icon('heroicon-o-envelope')
            ->formComponent(EmailComponent::class)
            ->priority(15)
            ->searchable()
            ->sortable()
            ->withArbitraryValues()
            ->withoutUserOptions()
            ->defaultValidationRules([ValidationRule::EMAIL])
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::MIN,
                ValidationRule::MAX,
            ]);
    }
}
