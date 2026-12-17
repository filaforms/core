<?php

declare(strict_types=1);

namespace FilaForms\Core\FeatureSystem;

use FilaForms\Core\Enums\FilaFormsFeature;

/**
 * Simple fluent builder for configuring Fila Forms features
 */
final class FeatureConfigurator
{
    private array $features = [];

    private function __construct()
    {
        //
    }

    /**
     * Start building feature configuration
     */
    public static function configure(): self
    {
        return new self;
    }

    /**
     * Enable one or more features
     */
    public function enable(FilaFormsFeature ...$features): self
    {
        foreach ($features as $feature) {
            $this->features[$feature->value] = true;
        }

        return $this;
    }

    /**
     * Disable one or more features
     */
    public function disable(FilaFormsFeature ...$features): self
    {
        foreach ($features as $feature) {
            $this->features[$feature->value] = false;
        }

        return $this;
    }

    /**
     * Check if a feature is enabled
     */
    public function isEnabled(FilaFormsFeature $feature): bool
    {
        return $this->features[$feature->value] ?? $feature->defaultEnabled();
    }

    /**
     * Restore the configurator from var_export
     */
    public static function __set_state(array $properties): self
    {
        $instance = new self;

        foreach ($properties as $property => $value) {
            $instance->$property = $value;
        }

        return $instance;
    }
}
