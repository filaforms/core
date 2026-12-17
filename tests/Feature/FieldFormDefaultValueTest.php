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
use FilaForms\Core\Filament\Schemas\FieldForm;
use FilaForms\Core\Livewire\ManageFormSection;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Support\Features;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\LaravelData\DataCollection;

uses(RefreshDatabase::class);

function flattenFieldFormComponents(array $components): array
{
    $flat = [];
    foreach ($components as $component) {
        $flat[] = $component;
        if (method_exists($component, 'getDefaultChildComponents')) {
            try {
                $children = $component->getDefaultChildComponents();
            } catch (Throwable) {
                continue;
            }

            if ($children instanceof Schema) {
                $children = $children->getComponents();
            }

            if (is_array($children)) {
                $flat = array_merge($flat, flattenFieldFormComponents($children));
            }
        }
    }

    return $flat;
}

test('FieldForm schema includes a default-value input named "default"', function (): void {
    $schema = FieldForm::schema();
    $flat = flattenFieldFormComponents($schema);

    $defaultInputs = array_filter($flat, function (Component $c): bool {
        if (! method_exists($c, 'getName')) {
            return false;
        }

        try {
            $name = $c->getName();
        } catch (Throwable) {
            return false;
        }

        return str_starts_with((string) $name, 'default');
    });

    expect($defaultInputs)->not->toBeEmpty();
});

test('FieldForm uses uniform "default" path (no nested "default.0" paths)', function (): void {
    $schema = FieldForm::schema();
    $flat = flattenFieldFormComponents($schema);

    $names = collect($flat)
        ->filter(fn (Component $c): bool => method_exists($c, 'getName'))
        ->map(function (Component $c): ?string {
            try {
                return (string) $c->getName();
            } catch (Throwable) {
                return null;
            }
        })
        ->filter()
        ->all();

    $nestedDefaults = array_filter($names, fn (string $name): bool => str_starts_with($name, 'default.'));

    expect($nestedDefaults)->toBeEmpty();
});

describe('FieldForm Default Value round-trip', function (): void {
    afterEach(function (): void {
        Features::reset();
    });

    beforeEach(function (): void {
        $this->form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            FormFieldData::from([
                                'id' => 'field-1',
                                'code' => 'role',
                                'type' => 'select',
                                'label' => 'Role',
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'options' => new DataCollection(FormFieldOptionData::class, [
                                    FormFieldOptionData::from(['value' => 'qa_engineer', 'label' => 'QA Engineer']),
                                    FormFieldOptionData::from(['value' => 'developer', 'label' => 'Developer']),
                                ]),
                                'default' => ['qa_engineer'],
                            ]),
                        ],
                    ]),
                ],
            ]),
        ]);

        $this->section = [
            'id' => 'section-1',
            'code' => 'section-1',
            'name' => 'Section',
        ];
    });

    it('hydrates select default from stored ["qa_engineer"] back into the form as scalar "qa_engineer"', function (): void {
        $component = Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])
            ->set('activeFieldId', 'field-1')
            ->call('mountAction', 'editField');

        $mountedActions = $component->get('mountedActions');
        $actionData = $mountedActions[0]['data'] ?? [];

        expect($actionData['default'] ?? null)->toBe(['qa_engineer']);
        expect($actionData['_default_single_option'] ?? null)->toBe('qa_engineer');
    });

    it('persists select default as ["qa_engineer"] (no nested arrays) after editField save', function (): void {
        Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])
            ->set('activeFieldId', 'field-1')
            ->call('mountAction', 'editField')
            ->call('callMountedAction')
            ->assertHasNoErrors();

        $field = $this->form->fresh()->getFormSchema()->sections->first()->fields->first();

        expect($field->default)->toBe(['qa_engineer']);
    });

    it('updates select default to a new value and stores it as a flat array', function (): void {
        Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])
            ->set('activeFieldId', 'field-1')
            ->call('mountAction', 'editField')
            ->set('mountedActions.0.data._default_single_option', 'developer')
            ->set('mountedActions.0.data.default', ['developer'])
            ->call('callMountedAction')
            ->assertHasNoErrors();

        $field = $this->form->fresh()->getFormSchema()->sections->first()->fields->first();

        expect($field->default)->toBe(['developer']);
    });

    it('persists text-field default as flat array with new value', function (): void {
        $form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            FormFieldData::from([
                                'id' => 'field-text',
                                'code' => 'name',
                                'type' => 'text',
                                'label' => 'Name',
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                                'default' => ['Existing'],
                            ]),
                        ],
                    ]),
                ],
            ]),
        ]);

        Livewire::test(ManageFormSection::class, [
            'form' => $form,
            'section' => $this->section,
        ])
            ->set('activeFieldId', 'field-text')
            ->call('mountAction', 'editField')
            ->set('mountedActions.0.data._default_text', 'NewValue')
            ->set('mountedActions.0.data.default', ['NewValue'])
            ->call('callMountedAction')
            ->assertHasNoErrors();

        $field = $form->fresh()->getFormSchema()->sections->first()->fields->first();

        expect($field->default)->toBe(['NewValue']);
    });

    it('persists boolean default as ["1"] when saved from checkbox/toggle field', function (): void {
        $form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            FormFieldData::from([
                                'id' => 'field-bool',
                                'code' => 'agree',
                                'type' => 'checkbox',
                                'label' => 'Agree',
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                                'default' => ['1'],
                            ]),
                        ],
                    ]),
                ],
            ]),
        ]);

        $component = Livewire::test(ManageFormSection::class, [
            'form' => $form,
            'section' => $this->section,
        ])
            ->set('activeFieldId', 'field-bool')
            ->call('mountAction', 'editField');

        $actionData = $component->get('mountedActions')[0]['data'] ?? [];

        expect($actionData['default'] ?? null)->toBe(['1']);
        expect($actionData['_default_boolean'] ?? null)->toBeTrue();

        $component->call('callMountedAction')->assertHasNoErrors();

        $field = $form->fresh()->getFormSchema()->sections->first()->fields->first();
        expect($field->default)->toBe(['1']);
    });

    it('persists date default as ISO array after editField save', function (): void {
        $form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            FormFieldData::from([
                                'id' => 'field-date',
                                'code' => 'birthday',
                                'type' => 'date',
                                'label' => 'Birthday',
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                                'default' => ['2026-05-02'],
                            ]),
                        ],
                    ]),
                ],
            ]),
        ]);

        $component = Livewire::test(ManageFormSection::class, [
            'form' => $form,
            'section' => $this->section,
        ])
            ->set('activeFieldId', 'field-date')
            ->call('mountAction', 'editField');

        $actionData = $component->get('mountedActions')[0]['data'] ?? [];

        expect($actionData['default'] ?? null)->toBe(['2026-05-02']);
        expect($actionData['_default_date'] ?? null)->toBe('2026-05-02');

        $component->call('callMountedAction')->assertHasNoErrors();

        $field = $form->fresh()->getFormSchema()->sections->first()->fields->first();
        expect($field->default)->toBe(['2026-05-02']);
    });

    it('hydrates date-time default from stored ["2026-05-02 14:30:00"]', function (): void {
        $this->form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            FormFieldData::from([
                                'id' => 'field-1',
                                'code' => 'meeting_at',
                                'type' => 'date-time',
                                'label' => 'Meeting at',
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                                'default' => ['2026-05-02 14:30:00'],
                            ]),
                        ],
                    ]),
                ],
            ]),
        ]);

        $component = Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])
            ->set('activeFieldId', 'field-1')
            ->call('mountAction', 'editField');

        $mountedActions = $component->get('mountedActions');
        $actionData = $mountedActions[0]['data'] ?? [];

        expect($actionData['default'] ?? null)->toBe(['2026-05-02 14:30:00']);
        expect($actionData['_default_datetime'] ?? null)->toBe('2026-05-02 14:30:00');
    });

    it('clears default when field type is switched in the editor', function (): void {
        Features::setConfigurator(
            FeatureConfigurator::configure()->disable(FilaFormsFeature::FIELD_TYPE_LOCK)
        );

        $this->form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            FormFieldData::from([
                                'id' => 'field-1',
                                'code' => 'note',
                                'type' => 'text',
                                'label' => 'Note',
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                                'default' => ['hello'],
                            ]),
                        ],
                    ]),
                ],
            ]),
        ]);

        Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])
            ->set('activeFieldId', 'field-1')
            ->call('mountAction', 'editField')
            ->set('mountedActions.0.data.type', 'select')
            ->set('mountedActions.0.data.options', [
                ['value' => 'a', 'label' => 'A'],
                ['value' => 'b', 'label' => 'B'],
            ])
            ->call('callMountedAction')
            ->assertHasNoErrors();

        $field = $this->form->fresh()->getFormSchema()->sections->first()->fields->first();

        expect($field->default)->toBeNull();
        expect($field->type)->toBe('select');
    });

    it('does not crash when a Select field has an unfilled option (Add Option just clicked)', function (): void {
        $form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            FormFieldData::from([
                                'id' => 'field-1',
                                'code' => 'role',
                                'type' => 'select',
                                'label' => 'Role',
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'options' => new DataCollection(FormFieldOptionData::class, [
                                    FormFieldOptionData::from(['value' => 'developer', 'label' => 'Developer']),
                                ]),
                                'default' => null,
                            ]),
                        ],
                    ]),
                ],
            ]),
        ]);

        Livewire::test(ManageFormSection::class, [
            'form' => $form,
            'section' => $this->section,
        ])
            ->set('activeFieldId', 'field-1')
            ->call('mountAction', 'editField')
            ->set('mountedActions.0.data.options', [
                ['value' => 'developer', 'label' => 'Developer', 'color' => null],
                ['value' => null, 'color' => null],
            ])
            ->assertHasNoErrors()
            ->assertSuccessful();
    });

    it('does not crash when a Radio field has an unfilled option (Add Option just clicked)', function (): void {
        $form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            FormFieldData::from([
                                'id' => 'field-1',
                                'code' => 'choice',
                                'type' => 'radio',
                                'label' => 'Choice',
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'options' => new DataCollection(FormFieldOptionData::class, [
                                    FormFieldOptionData::from(['value' => 'yes', 'label' => 'Yes']),
                                ]),
                                'default' => null,
                            ]),
                        ],
                    ]),
                ],
            ]),
        ]);

        Livewire::test(ManageFormSection::class, [
            'form' => $form,
            'section' => $this->section,
        ])
            ->set('activeFieldId', 'field-1')
            ->call('mountAction', 'editField')
            ->set('mountedActions.0.data.options', [
                ['value' => 'yes', 'label' => 'Yes', 'color' => null],
                ['value' => null, 'color' => null],
            ])
            ->assertHasNoErrors()
            ->assertSuccessful();
    });

    it('does not crash when a multi-select field has an unfilled option (Add Option just clicked)', function (): void {
        $form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            FormFieldData::from([
                                'id' => 'field-1',
                                'code' => 'tags',
                                'type' => 'multi-select',
                                'label' => 'Tags',
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'options' => new DataCollection(FormFieldOptionData::class, [
                                    FormFieldOptionData::from(['value' => 'a', 'label' => 'A']),
                                ]),
                                'default' => null,
                            ]),
                        ],
                    ]),
                ],
            ]),
        ]);

        Livewire::test(ManageFormSection::class, [
            'form' => $form,
            'section' => $this->section,
        ])
            ->set('activeFieldId', 'field-1')
            ->call('mountAction', 'editField')
            ->set('mountedActions.0.data.options', [
                ['value' => 'a', 'label' => 'A', 'color' => null],
                ['value' => null, 'color' => null],
            ])
            ->assertHasNoErrors()
            ->assertSuccessful();
    });

    it('persists multi-select default as array with multiple values (no extra nesting)', function (): void {
        $form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            FormFieldData::from([
                                'id' => 'field-multi',
                                'code' => 'tags',
                                'type' => 'multi-select',
                                'label' => 'Tags',
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'options' => new DataCollection(FormFieldOptionData::class, [
                                    FormFieldOptionData::from(['value' => 'a', 'label' => 'A']),
                                    FormFieldOptionData::from(['value' => 'b', 'label' => 'B']),
                                ]),
                                'default' => ['a', 'b'],
                            ]),
                        ],
                    ]),
                ],
            ]),
        ]);

        Livewire::test(ManageFormSection::class, [
            'form' => $form,
            'section' => $this->section,
        ])
            ->set('activeFieldId', 'field-multi')
            ->call('mountAction', 'editField')
            ->call('callMountedAction')
            ->assertHasNoErrors();

        $field = $form->fresh()->getFormSchema()->sections->first()->fields->first();

        expect($field->default)->toBe(['a', 'b']);
    });
});
