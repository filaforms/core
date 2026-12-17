<?php

declare(strict_types=1);

namespace FilaForms\Core\Support;

use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\FeatureSystem\FeatureConfigurator;

/**
 * Helper class for checking feature flags throughout the application.
 *
 * Note: Test override is scoped to test execution only (Octane-safe).
 */
final class Features
{
    /**
     * Override for testing only - not used in production
     */
    private static ?FeatureConfigurator $testConfigurator = null;

    /**
     * Check if a feature is enabled
     */
    public static function enabled(FilaFormsFeature $feature): bool
    {
        return self::getConfigurator()?->isEnabled($feature) ?? false;
    }

    /**
     * Check if a feature is disabled
     */
    public static function disabled(FilaFormsFeature $feature): bool
    {
        return ! self::enabled($feature);
    }

    /**
     * Get the feature configurator instance
     */
    private static function getConfigurator(): ?FeatureConfigurator
    {
        // Test override takes precedence
        if (self::$testConfigurator instanceof FeatureConfigurator) {
            return self::$testConfigurator;
        }

        $features = config('filaforms.features');

        // Handle cached config which may serialize object to array
        if ($features instanceof FeatureConfigurator) {
            return $features;
        }

        return null;
    }

    /**
     * Reset test configurator (for testing only)
     */
    public static function reset(): void
    {
        self::$testConfigurator = null;
    }

    /**
     * Set test configurator (for testing only)
     */
    public static function setConfigurator(FeatureConfigurator $configurator): void
    {
        self::$testConfigurator = $configurator;
    }
}
