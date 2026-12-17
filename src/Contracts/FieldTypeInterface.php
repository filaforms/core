<?php

declare(strict_types=1);

namespace FilaForms\Core\Contracts;

use FilaForms\Core\Data\Fields\FieldTypeData;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;

/**
 * Contract for defining field types that can be registered dynamically.
 *
 * @property-read FieldTypeData $data Field type configuration data with full type hints
 *
 * @phpstan-require-extends BaseFieldType
 */
interface FieldTypeInterface
{
    /**
     * Configure the field type capabilities and behaviors.
     * This method provides a fluent API for defining all field type characteristics.
     */
    public function configure(): FieldSchema;
}
