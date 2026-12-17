<?php

declare(strict_types=1);

namespace FilaForms\Core\Enums;

/**
 * Enum defining the configuration capabilities that field types can support
 * Controls what sections appear in the field edit modal
 */
enum FieldTypeCapability: string
{
    case PLACEHOLDER = 'placeholder';
    case DESCRIPTION = 'description';
    case VALIDATION = 'validation';
    case SETTINGS = 'settings';
    case OPTIONS = 'options';
    case DEFAULT_VALUE = 'default_value';

    /**
     * Get human-readable label for the capability
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::PLACEHOLDER => (string) __('filaforms::enums.field_type_capability.labels.placeholder'),
            self::DESCRIPTION => (string) __('filaforms::enums.field_type_capability.labels.description'),
            self::VALIDATION => (string) __('filaforms::enums.field_type_capability.labels.validation'),
            self::SETTINGS => (string) __('filaforms::enums.field_type_capability.labels.settings'),
            self::OPTIONS => (string) __('filaforms::enums.field_type_capability.labels.options'),
            self::DEFAULT_VALUE => (string) __('filaforms::enums.field_type_capability.labels.default_value'),
        };
    }

    /**
     * Get description of what this capability enables
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::PLACEHOLDER => (string) __('filaforms::enums.field_type_capability.descriptions.placeholder'),
            self::DESCRIPTION => (string) __('filaforms::enums.field_type_capability.descriptions.description'),
            self::VALIDATION => (string) __('filaforms::enums.field_type_capability.descriptions.validation'),
            self::SETTINGS => (string) __('filaforms::enums.field_type_capability.descriptions.settings'),
            self::OPTIONS => (string) __('filaforms::enums.field_type_capability.descriptions.options'),
            self::DEFAULT_VALUE => (string) __('filaforms::enums.field_type_capability.descriptions.default_value'),
        };
    }
}
