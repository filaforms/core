<?php

declare(strict_types=1);

namespace FilaForms\Core\Contracts;

use FilaForms\Core\Enums\FieldTypeCapability;

/**
 * Interface for field types to declare their configuration capabilities
 * Controls what sections appear in the field edit modal
 */
interface FieldTypeCapabilities
{
    /**
     * Get array of supported capabilities for this field type
     *
     * @return array<FieldTypeCapability>
     */
    public function getSupportedCapabilities(): array;

    /**
     * Check if this field type supports a specific capability
     */
    public function supportsCapability(FieldTypeCapability $capability): bool;
}
