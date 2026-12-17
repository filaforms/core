<?php

declare(strict_types=1);

namespace FilaForms\Core\Contracts;

use FilaForms\Core\Data\Fields\FormFieldData;
use Filament\Forms\Components\Field;

/**
 * Interface for form component adapters.
 * Each implementation creates a specific Filament form component.
 */
interface FormComponentInterface
{
    /**
     * Create a Filament form component from field data.
     */
    public function create(FormFieldData $field): Field;
}
