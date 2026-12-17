<?php

declare(strict_types=1);

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\FeatureSystem\FeatureConfigurator;
use FilaForms\Core\Livewire\ManageFormSection;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Support\Features;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\LaravelData\DataCollection;

mutates(ManageFormSection::class);

uses(RefreshDatabase::class);

describe('Inline Field Editing', function (): void {

    beforeEach(function (): void {
        // Create a form with a field for testing
        $this->form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Test Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            FormFieldData::from([
                                'id' => 'field-1',
                                'code' => 'field_1',
                                'type' => 'text',
                                'label' => 'Original Label',
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, [
                                    ValidationRuleData::from(['name' => 'required', 'parameters' => []]),
                                    ValidationRuleData::from(['name' => 'min', 'parameters' => ['min' => '3']]),
                                ]),
                                'settings' => new FormFieldSettingsData,
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                            ]),
                        ],
                    ]),
                ],
            ]),
        ]);

        $this->section = [
            'id' => 'section-1',
            'code' => 'section-1',
            'name' => 'Test Section',
        ];

        $this->field = [
            'id' => 'field-1',
            'code' => 'field_1',
            'type' => 'text',
            'label' => 'Original Label',
        ];
    });

    afterEach(function (): void {
        Features::reset();
    });

    it('updates field label through inline edit', function (): void {
        Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])
            ->call('updateFieldInline', 'section-1', 'field-1', 'Updated Label', true)
            ->assertDispatched('field-updated')
            ->assertDispatched('form-updated')
            ->assertHasNoErrors();

        // Verify the field was updated in the database
        $updatedForm = $this->form->fresh();
        $schema = $updatedForm->getFormSchema();
        $section = $schema->sections->first();
        $field = $section->fields->first();

        expect($field->label)->toBe('Updated Label');
        expect($field->isRequired())->toBeTrue();
    });

    it('adds required validation rule when toggled on', function (): void {
        // Create field without required rule
        $this->form->updateField('section-1', 'field-1', [
            'validationRules' => [
                ValidationRuleData::from(['name' => 'min', 'parameters' => ['min' => '3']]),
            ],
        ]);

        Livewire::test(ManageFormSection::class, [
            'form' => $this->form->fresh(),
            'section' => $this->section,
        ])
            ->call('updateFieldInline', 'section-1', 'field-1', 'Test Label', true)
            ->assertDispatched('field-updated')
            ->assertDispatched('form-updated')
            ->assertHasNoErrors();

        // Verify required rule was added
        $updatedForm = $this->form->fresh();
        $field = $updatedForm->getFormSchema()->sections->first()->fields->first();

        expect($field->isRequired())->toBeTrue();
        expect($field->validationRules->toCollection()->pluck('name')->toArray())
            ->toContain('required', 'min');
    });

    it('removes required validation rule when toggled off', function (): void {
        Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])
            ->call('updateFieldInline', 'section-1', 'field-1', 'Test Label', false)
            ->assertDispatched('field-updated')
            ->assertDispatched('form-updated')
            ->assertHasNoErrors();

        // Verify required rule was removed
        $updatedForm = $this->form->fresh();
        $field = $updatedForm->getFormSchema()->sections->first()->fields->first();

        expect($field->isRequired())->toBeFalse();
        expect($field->validationRules->toCollection()->pluck('name')->toArray())
            ->not->toContain('required')
            ->toContain('min');
    });

    it('validates empty label and silently fails', function (): void {
        Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])
            ->call('updateFieldInline', 'section-1', 'field-1', '', false)
            ->assertNotDispatched('field-updated')
            ->assertNotDispatched('form-updated');

        // Verify field was not updated
        $field = $this->form->fresh()->getFormSchema()->sections->first()->fields->first();
        expect($field->label)->toBe('Original Label');
    });

    it('validates label length and silently fails', function (): void {
        $longLabel = str_repeat('a', 256);

        Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])
            ->call('updateFieldInline', 'section-1', 'field-1', $longLabel, false)
            ->assertNotDispatched('field-updated')
            ->assertNotDispatched('form-updated');

        // Verify field was not updated
        $field = $this->form->fresh()->getFormSchema()->sections->first()->fields->first();
        expect($field->label)->toBe('Original Label');
    });

    it('trims label before validation', function (): void {
        Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])
            ->call('updateFieldInline', 'section-1', 'field-1', '  Trimmed Label  ', true)
            ->assertDispatched('field-updated')
            ->assertDispatched('form-updated')
            ->assertHasNoErrors();

        // Verify the label was trimmed
        $updatedForm = $this->form->fresh();
        $field = $updatedForm->getFormSchema()->sections->first()->fields->first();

        expect($field->label)->toBe('Trimmed Label');
    });

    it('preserves other validation rules when updating required', function (): void {
        Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])
            ->call('updateFieldInline', 'section-1', 'field-1', 'New Label', false)
            ->assertHasNoErrors();

        // Verify other rules are preserved
        $updatedForm = $this->form->fresh();
        $field = $updatedForm->getFormSchema()->sections->first()->fields->first();
        $rules = $field->validationRules->toCollection();

        expect($field->label)->toBe('New Label');
        expect($rules->pluck('name')->toArray())->toContain('min');
        expect($rules->firstWhere('name', 'min')->parameters)->toBe(['min' => '3']);
    });

    it('updates field width', function (): void {
        // Enable width control feature
        Features::setConfigurator(
            FeatureConfigurator::configure()->enable(FilaFormsFeature::FIELD_UI_WIDTH_CONTROL)
        );

        Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])
            ->call('updateFieldWidth', 'section-1', 'field-1', 50)
            ->assertDispatched('form-updated')
            ->assertHasNoErrors();

        // Verify the width was updated
        $updatedForm = $this->form->fresh();
        $field = $updatedForm->getFormSchema()->sections->first()->fields->first();

        expect($field->width)->toBe('50');
    });

    it('validates invalid field width', function (): void {
        // Enable width control feature
        Features::setConfigurator(
            FeatureConfigurator::configure()->enable(FilaFormsFeature::FIELD_UI_WIDTH_CONTROL)
        );

        Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])
            ->call('updateFieldWidth', 'section-1', 'field-1', 999) // Invalid width
            ->assertNotDispatched('form-updated');

        // Verify width was not updated
        $field = $this->form->fresh()->getFormSchema()->sections->first()->fields->first();
        expect($field->width)->toBe('100');
    });

    it('handles field not found gracefully', function (): void {
        Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])
            ->call('updateFieldInline', 'section-1', 'non-existent', 'Test', true)
            ->assertNotDispatched('field-updated')
            ->assertNotDispatched('form-updated');
    });
});

describe('Inline Edit Integration with ManagesFormSchema', function (): void {

    it('properly normalizes field data during inline updates', function (): void {
        $form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Test Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            FormFieldData::from([
                                'id' => 'field-1',
                                'code' => 'field_1',
                                'type' => 'text',
                                'label' => 'Test Field',
                                'description' => 'Test Description',
                                'placeholder' => 'Test Placeholder',
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => FormFieldSettingsData::from([
                                    'visibleInList' => false,
                                ]),
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                            ]),
                        ],
                    ]),
                ],
            ]),
        ]);

        // Update using inline edit data format
        $form->updateField('section-1', 'field-1', [
            'label' => 'Updated Label',
            'validationRules' => [
                ['name' => 'required', 'parameters' => []],
                ['name' => 'email', 'parameters' => []],
            ],
        ]);

        $updatedForm = $form->fresh();
        $field = $updatedForm->getFormSchema()->sections->first()->fields->first();

        // Verify the update worked correctly
        expect($field->label)->toBe('Updated Label');
        expect($field->isRequired())->toBeTrue();
        expect($field->validationRules)->toBeInstanceOf(DataCollection::class);
        expect($field->validationRules->count())->toBe(2);

        // Verify other fields were preserved
        expect($field->description)->toBe('Test Description');
        expect($field->placeholder)->toBe('Test Placeholder');
        expect($field->settings->visibleInList)->toBeFalse();
    });

    it('handles mixed validation rule formats', function (): void {
        $form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => 'test-section',
                        'code' => 'test-section',
                        'name' => 'Test Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => new DataCollection(FormFieldData::class, []),
                    ]),
                ],
            ]),
        ]);
        $schema = $form->getFormSchema();
        $sectionId = $schema->sections->first()->id;

        // Add field with no validation rules
        $form->addField($sectionId, [
            'type' => 'text',
            'label' => 'Test Field',
        ]);

        $field = $form->fresh()->getFormSchema()->sections->first()->fields->last();
        $fieldId = $field->id;

        // Update with ValidationRuleData objects
        $form->updateField($sectionId, $fieldId, [
            'validationRules' => [
                ValidationRuleData::from(['name' => 'required', 'parameters' => []]),
                ValidationRuleData::from(['name' => 'max', 'parameters' => ['max' => '100']]),
            ],
        ]);

        $updatedField = $form->fresh()->getFormSchema()->sections->first()->fields->last();
        expect($updatedField->validationRules->count())->toBe(2);
        expect($updatedField->isRequired())->toBeTrue();

        // Update with plain arrays (as from inline edit)
        $form->updateField($sectionId, $fieldId, [
            'validationRules' => [
                ['name' => 'min', 'parameters' => ['min' => '5']],
            ],
        ]);

        $finalField = $form->fresh()->getFormSchema()->sections->first()->fields->last();
        expect($finalField->validationRules->count())->toBe(1);
        expect($finalField->isRequired())->toBeFalse();
        expect($finalField->validationRules->first()->name)->toBe('min');
    });

    it('preserves field options when updating other field properties', function (): void {
        $form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => 'test-section',
                        'code' => 'test-section',
                        'name' => 'Test Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            FormFieldData::from([
                                'id' => 'select-field',
                                'code' => 'select_field',
                                'type' => 'select',
                                'label' => 'Select Field',
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'visibilityConditions' => [],
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'options' => new DataCollection(FormFieldOptionData::class, [
                                    FormFieldOptionData::from([
                                        'value' => 'Option 1',
                                        'color' => '#ff0000',
                                        'sortOrder' => 0,
                                    ]),
                                    FormFieldOptionData::from([
                                        'value' => 'Option 2',
                                        'color' => '#00ff00',
                                        'sortOrder' => 1,
                                    ]),
                                    FormFieldOptionData::from([
                                        'value' => 'Option 3',
                                        'color' => '#0000ff',
                                        'sortOrder' => 2,
                                    ]),
                                ]),
                            ]),
                        ],
                    ]),
                ],
            ]),
        ]);

        // Get initial state
        $initialField = $form->getFormSchema()->sections->first()->fields->first();
        expect($initialField->options->count())->toBe(3);
        expect($initialField->options->toArray()[0]['value'])->toBe('Option 1');
        expect($initialField->options->toArray()[0]['color'])->toBe('#ff0000');

        // Update field label and validation rules (simulating inline edit)
        $form->updateField('test-section', 'select-field', [
            'label' => 'Updated Select Field',
            'validationRules' => [
                ['name' => 'required', 'parameters' => []],
            ],
        ]);

        // Verify options were preserved
        $updatedField = $form->fresh()->getFormSchema()->sections->first()->fields->first();
        expect($updatedField->label)->toBe('Updated Select Field');
        expect($updatedField->isRequired())->toBeTrue();
        expect($updatedField->options->count())->toBe(3);
        expect($updatedField->options->toArray()[0]['value'])->toBe('Option 1');
        expect($updatedField->options->toArray()[0]['color'])->toBe('#ff0000');
        expect($updatedField->options->toArray()[1]['value'])->toBe('Option 2');
        expect($updatedField->options->toArray()[2]['value'])->toBe('Option 3');
    });
});
