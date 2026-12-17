<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Components\Forms\RichEditorComponent;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;

/**
 * Field type definition for Rich Editor fields.
 */
final class RichEditorFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::text()
            ->key('rich-editor')
            ->label(__('filaforms::admin.field_types.rich_editor.label'))
            ->icon('mdi-format-text')
            ->formComponent(RichEditorComponent::class)
            ->priority(80)
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::MIN,
                ValidationRule::MAX,
            ]);
    }
}
