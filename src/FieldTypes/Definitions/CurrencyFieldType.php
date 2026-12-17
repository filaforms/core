<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Components\Forms\CurrencyComponent;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;

/**
 * Field type definition for Currency fields.
 */
class CurrencyFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::float()
            ->key('currency')
            ->label(__('filaforms::admin.field_types.currency.label'))
            ->icon('mdi-currency-usd')
            ->formComponent(CurrencyComponent::class)
            ->priority(25)
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::NUMERIC,
                ValidationRule::DECIMAL,
                ValidationRule::MIN,
                ValidationRule::MAX,
                ValidationRule::BETWEEN,
            ]);
    }
}
