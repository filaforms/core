<?php

declare(strict_types=1);

use FilaForms\Core\Data\Experience\FormExperienceData;
use FilaForms\Core\Enums\FormLayout;
use FilaForms\Core\Livewire\FormRenderer;

mutates(FormRenderer::class);

it('defaults to stacked layout', function (): void {
    $experience = new FormExperienceData;

    expect($experience->formLayout)->toBe(FormLayout::Stacked);
});

it('defaults to stacked layout via createDefault', function (): void {
    $experience = FormExperienceData::createDefault();

    expect($experience->formLayout)->toBe(FormLayout::Stacked);
});

it('supports horizontal layout from array data', function (): void {
    $experience = FormExperienceData::from([
        'form_layout' => 'horizontal',
    ]);

    expect($experience->formLayout)->toBe(FormLayout::Horizontal);
});

it('supports stacked layout from array data', function (): void {
    $experience = FormExperienceData::from([
        'form_layout' => 'stacked',
    ]);

    expect($experience->formLayout)->toBe(FormLayout::Stacked);
});

it('has translatable labels on FormLayout enum', function (): void {
    expect(FormLayout::Stacked->getLabel())->toBe('Stacked');
    expect(FormLayout::Horizontal->getLabel())->toBe('Horizontal');
});
