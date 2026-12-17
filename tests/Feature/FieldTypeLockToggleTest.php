<?php

declare(strict_types=1);

use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\FeatureSystem\FeatureConfigurator;
use FilaForms\Core\Support\Features;

describe('Field Type Lock Toggle', function (): void {

    afterEach(function (): void {
        Features::reset();
    });

    it('reports enabled when FIELD_TYPE_LOCK feature is enabled', function (): void {
        Features::setConfigurator(
            FeatureConfigurator::configure()
                ->enable(FilaFormsFeature::FIELD_TYPE_LOCK)
        );

        expect(Features::enabled(FilaFormsFeature::FIELD_TYPE_LOCK))->toBeTrue();
    });

    it('unlocks field type selector when feature is disabled', function (): void {
        Features::setConfigurator(
            FeatureConfigurator::configure()
                ->disable(FilaFormsFeature::FIELD_TYPE_LOCK)
        );

        expect(Features::enabled(FilaFormsFeature::FIELD_TYPE_LOCK))->toBeFalse();
    });
});
