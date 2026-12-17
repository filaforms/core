<?php

declare(strict_types=1);

use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\FeatureSystem\FeatureConfigurator;

mutates(FeatureConfigurator::class);

// --- Default behavior ---

it('enables ANALYTICS by default', function (): void {
    $configurator = FeatureConfigurator::configure();

    expect($configurator->isEnabled(FilaFormsFeature::ANALYTICS))->toBeTrue();
});

it('enables FIELD_UI_WIDTH_CONTROL by default', function (): void {
    $configurator = FeatureConfigurator::configure();

    expect($configurator->isEnabled(FilaFormsFeature::FIELD_UI_WIDTH_CONTROL))->toBeTrue();
});

it('enables FIELD_CONDITIONAL_VISIBILITY by default', function (): void {
    $configurator = FeatureConfigurator::configure();

    expect($configurator->isEnabled(FilaFormsFeature::FIELD_CONDITIONAL_VISIBILITY))->toBeTrue();
});

it('enables FIELD_TYPE_LOCK by default', function (): void {
    $configurator = FeatureConfigurator::configure();

    expect($configurator->isEnabled(FilaFormsFeature::FIELD_TYPE_LOCK))->toBeTrue();
});

it('disables MULTI_TENANCY by default', function (): void {
    $configurator = FeatureConfigurator::configure();

    expect($configurator->isEnabled(FilaFormsFeature::MULTI_TENANCY))->toBeFalse();
});

it('disables notification features by default', function (): void {
    $configurator = FeatureConfigurator::configure();

    expect($configurator->isEnabled(FilaFormsFeature::NOTIFICATIONS_EMAIL_ADMIN))->toBeFalse()
        ->and($configurator->isEnabled(FilaFormsFeature::NOTIFICATIONS_EMAIL_AUTO_RESPONSE))->toBeFalse()
        ->and($configurator->isEnabled(FilaFormsFeature::NOTIFICATIONS_IN_APP))->toBeFalse();
});

// --- Explicit config overrides defaults ---

it('can enable a default-disabled feature', function (): void {
    $configurator = FeatureConfigurator::configure()
        ->enable(FilaFormsFeature::MULTI_TENANCY);

    expect($configurator->isEnabled(FilaFormsFeature::MULTI_TENANCY))->toBeTrue();
});

it('gives explicit config priority over defaults for every feature', function (FilaFormsFeature $feature): void {
    $enabled = FeatureConfigurator::configure()->enable($feature);
    $disabled = FeatureConfigurator::configure()->disable($feature);

    expect($enabled->isEnabled($feature))->toBeTrue()
        ->and($disabled->isEnabled($feature))->toBeFalse();
})->with(fn (): array => FilaFormsFeature::cases());
