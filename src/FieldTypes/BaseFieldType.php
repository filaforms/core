<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes;

use FilaForms\Core\Contracts\FieldTypeInterface;
use FilaForms\Core\Data\Fields\FieldTypeData;
use FilaForms\Core\Models\Form;
use InvalidArgumentException;

/**
 * Abstract base class for FilaForms field types
 * Provides sensible defaults and supports both class-based and inline component definitions
 *
 * @property-read FieldTypeData $data Field type configuration data with full type hints
 */
abstract class BaseFieldType implements FieldTypeInterface
{
    private ?FieldTypeData $_data = null;

    abstract public function configure(): FieldSchema;

    /**
     * Get field type data with proper type hints and caching
     */
    public function getData(): FieldTypeData
    {
        if (! $this->_data instanceof FieldTypeData) {
            $this->_data = $this->configure()->data();
        }

        return $this->_data;
    }

    /**
     * Magic getter for clean property access: $fieldType->data
     */
    public function __get(string $property): mixed
    {
        if ($property === 'data') {
            return $this->getData();
        }

        throw new InvalidArgumentException(sprintf('Property %s does not exist', $property));
    }

    /**
     * Process a field's submission value before persistence.
     * Override in field types that need to transform data (e.g., store files).
     */
    public function processSubmissionValue(mixed $value, Form $form, string $fieldCode): mixed
    {
        return $value;
    }
}
