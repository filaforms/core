<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Components\Forms\LinkComponent;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;

/**
 * Field type definition for Link/URL fields.
 */
class LinkFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::string()
            ->key('link')
            ->label(__('filaforms::admin.field_types.link.label'))
            ->icon('mdi-link')
            ->formComponent(LinkComponent::class)
            ->priority(60)
            ->withArbitraryValues()
            ->withoutUserOptions()
            ->defaultValidationRules([ValidationRule::URL])
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::URL,
                ValidationRule::STARTS_WITH,
                ValidationRule::MIN,
                ValidationRule::MAX,
            ]);
    }
}
