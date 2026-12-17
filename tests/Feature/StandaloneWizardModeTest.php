<?php

declare(strict_types=1);

use FilaForms\Core\Data\Experience\FormExperienceData;
use FilaForms\Core\Enums\DisplayMode;
use FilaForms\Core\Livewire\FormRenderer;
use FilaForms\Core\Livewire\LiveFormPreview;
use Livewire\Livewire;

mutates(FormRenderer::class);

function standaloneWizardSchema(): array
{
    return [
        'id' => 'standalone_wizard_001',
        'name' => 'Standalone Wizard Form',
        'description' => 'Multi-step standalone form',
        'settings' => [
            'experience' => [
                'display_mode' => 'wizard',
                'submit_button_text' => 'Submit Application',
                'success_message' => 'Application received!',
                'allow_step_navigation' => true,
            ],
        ],
        'schema' => [
            'sections' => [
                [
                    'id' => 'sec_personal',
                    'code' => 'personal_info',
                    'name' => 'Personal Information',
                    'type' => 'section',
                    'description' => 'Your details',
                    'active' => true,
                    'sortOrder' => 0,
                    'settings' => [],
                    'fields' => [
                        [
                            'id' => 'fld_name',
                            'code' => 'full_name',
                            'type' => 'text',
                            'label' => 'Full Name',
                            'placeholder' => null,
                            'description' => null,
                            'active' => true,
                            'sortOrder' => 0,
                            'width' => '100',
                            'validationRules' => [],
                            'settings' => [],
                            'options' => [],
                        ],
                    ],
                ],
                [
                    'id' => 'sec_experience',
                    'code' => 'work_experience',
                    'name' => 'Work Experience',
                    'type' => 'section',
                    'description' => 'Your background',
                    'active' => true,
                    'sortOrder' => 1,
                    'settings' => [],
                    'fields' => [
                        [
                            'id' => 'fld_company',
                            'code' => 'company',
                            'type' => 'text',
                            'label' => 'Company',
                            'placeholder' => null,
                            'description' => null,
                            'active' => true,
                            'sortOrder' => 0,
                            'width' => '100',
                            'validationRules' => [],
                            'settings' => [],
                            'options' => [],
                        ],
                    ],
                ],
            ],
        ],
    ];
}

function standaloneSimpleSchema(): array
{
    return [
        'id' => 'standalone_simple_001',
        'name' => 'Standalone Simple Form',
        'settings' => [
            'experience' => [
                'display_mode' => 'simple',
                'submit_button_text' => 'Send',
            ],
        ],
        'schema' => [
            'sections' => [
                [
                    'id' => 'sec_main',
                    'code' => 'main',
                    'name' => 'Main Section',
                    'type' => 'section',
                    'description' => null,
                    'active' => true,
                    'sortOrder' => 0,
                    'settings' => [],
                    'fields' => [
                        [
                            'id' => 'fld_email',
                            'code' => 'email',
                            'type' => 'text',
                            'label' => 'Email',
                            'placeholder' => null,
                            'description' => null,
                            'active' => true,
                            'sortOrder' => 0,
                            'width' => '100',
                            'validationRules' => [],
                            'settings' => [],
                            'options' => [],
                        ],
                    ],
                ],
            ],
        ],
    ];
}

describe('Standalone Wizard Mode - FormRenderer', function (): void {

    it('renders in wizard mode when display_mode is wizard', function (): void {
        $component = Livewire::test(FormRenderer::class, [
            'formSchema' => standaloneWizardSchema(),
        ]);

        expect($component->instance()->isStandalone())->toBeTrue();

        $html = $component->html();
        expect($html)->toContain('Submit Application');
    });

    it('renders wizard with correct step structure', function (): void {
        $component = Livewire::test(FormRenderer::class, [
            'formSchema' => standaloneWizardSchema(),
        ]);

        $component->assertWizardCurrentStep(1);
    });

    it('supports wizard step navigation', function (): void {
        $component = Livewire::test(FormRenderer::class, [
            'formSchema' => standaloneWizardSchema(),
        ]);

        $component->set('data.custom_fields.full_name', 'John Doe')
            ->goToNextWizardStep()
            ->goToPreviousWizardStep();

        $component->assertWizardCurrentStep(1);
    });

    it('dispatches form-submitted event on submit', function (): void {
        Livewire::test(FormRenderer::class, [
            'formSchema' => standaloneWizardSchema(),
        ])
            ->call('submit')
            ->assertDispatched('form-submitted');
    });

    it('renders in simple mode when display_mode is simple', function (): void {
        $component = Livewire::test(FormRenderer::class, [
            'formSchema' => standaloneSimpleSchema(),
        ]);

        $html = $component->html();
        expect($html)->toContain('Send');
    });

    it('defaults to simple mode when no display_mode is set', function (): void {
        $schema = standaloneSimpleSchema();
        unset($schema['settings']['experience']['display_mode']);

        $component = Livewire::test(FormRenderer::class, [
            'formSchema' => $schema,
        ]);

        $html = $component->html();
        expect($html)->toContain('Send');
    });

    it('defaults to simple mode when settings are empty', function (): void {
        $schema = standaloneSimpleSchema();
        $schema['settings'] = [];

        Livewire::test(FormRenderer::class, [
            'formSchema' => $schema,
        ])->assertSuccessful();
    });
});

describe('Standalone Wizard Mode - LiveFormPreview null safety', function (): void {

    it('handles null formSchema without crashing', function (): void {
        $component = Livewire::test(LiveFormPreview::class, [
            'formSchema' => null,
        ]);

        $component->assertSuccessful();

        $previewText = $component->instance()->getPreviewModeText();
        expect($previewText)->toBeString()->not->toBeEmpty();
    });

    it('handles missing experience settings gracefully', function (): void {
        $component = Livewire::test(LiveFormPreview::class, [
            'formSchema' => [
                'settings' => [],
                'schema' => ['sections' => []],
            ],
        ]);

        $component->assertSuccessful();

        $previewText = $component->instance()->getPreviewModeText();
        expect($previewText)->toBe(__('filaforms::admin.preview.form_title'));
    });
});

describe('Standalone Wizard Mode - FormExperienceData parsing', function (): void {

    it('parses display_mode wizard from snake_case keys', function (): void {
        $experience = FormExperienceData::from([
            'display_mode' => 'wizard',
            'submit_button_text' => 'Apply Now',
            'allow_step_navigation' => true,
        ]);

        expect($experience->isWizardMode())->toBeTrue();
        expect($experience->displayMode)->toBe(DisplayMode::WIZARD);
        expect($experience->getSubmitButtonText())->toBe('Apply Now');
        expect($experience->allowStepNavigation)->toBeTrue();
    });

    it('parses display_mode wizard from camelCase keys', function (): void {
        $experience = FormExperienceData::from([
            'displayMode' => 'wizard',
            'submitButtonText' => 'Apply Now',
        ]);

        expect($experience->isWizardMode())->toBeTrue();
        expect($experience->displayMode)->toBe(DisplayMode::WIZARD);
    });

    it('defaults to simple mode when empty', function (): void {
        $experience = FormExperienceData::from([]);

        expect($experience->isSimpleMode())->toBeTrue();
        expect($experience->isWizardMode())->toBeFalse();
        expect($experience->displayMode)->toBe(DisplayMode::SIMPLE);
    });

    it('does not treat old incorrect key "mode" as wizard', function (): void {
        $experience = FormExperienceData::from(['mode' => 'wizard']);

        expect($experience->isWizardMode())->toBeFalse();
        expect($experience->isSimpleMode())->toBeTrue();
    });
});
