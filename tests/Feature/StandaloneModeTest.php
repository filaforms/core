<?php

declare(strict_types=1);

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Livewire\FormBuilder;
use FilaForms\Core\Livewire\FormRenderer;
use FilaForms\Core\Livewire\ManageFormSection;
use FilaForms\Core\Support\FormSchemaAdapter;
use Livewire\Livewire;
use Spatie\LaravelData\DataCollection;

mutates(FormRenderer::class);

describe('Standalone Mode - FormBuilder', function (): void {

    it('mounts in standalone mode with formSchema array', function (): void {
        $formSchema = [
            'schema' => [
                'sections' => [
                    [
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Test Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [],
                    ],
                ],
            ],
        ];

        $component = Livewire::test(FormBuilder::class, [
            'formSchema' => $formSchema,
        ]);

        // In standalone mode, isStandalone should return true
        expect($component->instance()->isStandalone())->toBeTrue();
        $component->assertDispatched('form-updated');
    });

    it('returns true for isStandalone when no form record exists', function (): void {
        $formSchema = ['schema' => ['sections' => []]];

        $component = Livewire::test(FormBuilder::class, [
            'formSchema' => $formSchema,
        ]);

        expect($component->instance()->isStandalone())->toBeTrue();
    });

    it('returns correct form schema array', function (): void {
        $formSchema = [
            'schema' => [
                'sections' => [
                    [
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Test Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [],
                    ],
                ],
            ],
        ];

        $component = Livewire::test(FormBuilder::class, [
            'formSchema' => $formSchema,
        ]);

        $schemaArray = $component->instance()->getFormSchemaArray();
        expect($schemaArray)->toBeArray();
        expect($schemaArray['schema']['sections'])->toHaveCount(1);
    });
});

describe('Standalone Mode - ManageFormSection', function (): void {

    it('works in standalone mode with formSchema', function (): void {
        $formSchema = [
            'schema' => [
                'sections' => [
                    FormSectionData::from([
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Test Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => new DataCollection(FormFieldData::class, [
                            FormFieldData::from([
                                'id' => 'field-1',
                                'code' => 'field_1',
                                'type' => 'text',
                                'label' => 'Test Field',
                                'sortOrder' => 0,
                                'active' => true,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                            ]),
                        ]),
                    ])->toArray(),
                ],
            ],
        ];

        $section = [
            'id' => 'section-1',
            'code' => 'section-1',
            'name' => 'Test Section',
        ];

        $component = Livewire::test(ManageFormSection::class, [
            'formSchema' => $formSchema,
            'section' => $section,
        ]);

        // isStandalone should return true
        expect($component->instance()->isStandalone())->toBeTrue();
    });

    it('dispatches schema-mutation in standalone mode for field updates', function (): void {
        $formSchema = [
            'schema' => [
                'sections' => [
                    FormSectionData::from([
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Test Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => new DataCollection(FormFieldData::class, [
                            FormFieldData::from([
                                'id' => 'field-1',
                                'code' => 'field_1',
                                'type' => 'text',
                                'label' => 'Test Field',
                                'sortOrder' => 0,
                                'active' => true,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                            ]),
                        ]),
                    ])->toArray(),
                ],
            ],
        ];

        $section = [
            'id' => 'section-1',
            'code' => 'section-1',
            'name' => 'Test Section',
        ];

        Livewire::test(ManageFormSection::class, [
            'formSchema' => $formSchema,
            'section' => $section,
        ])
            ->call('updateFieldInline', 'section-1', 'field-1', 'Updated Label', true)
            ->assertDispatched('schema-mutation');
    });
});

describe('Standalone Mode - FormSchemaAdapter', function (): void {

    it('correctly parses standalone schema', function (): void {
        $formSchema = [
            'schema' => [
                'sections' => [
                    [
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Test Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            [
                                'id' => 'text-field',
                                'code' => 'text_field',
                                'type' => 'text',
                                'label' => 'Text Field',
                                'sortOrder' => 0,
                                'active' => true,
                                'validationRules' => [],
                                'settings' => [],
                                'options' => [],
                            ],
                            [
                                'id' => 'select-field',
                                'code' => 'select_field',
                                'type' => 'select',
                                'label' => 'Select Field',
                                'sortOrder' => 1,
                                'active' => true,
                                'validationRules' => [],
                                'settings' => [],
                                'options' => [
                                    ['value' => 'Yes', 'sortOrder' => 0],
                                    ['value' => 'No', 'sortOrder' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $adapter = FormSchemaAdapter::fromJson($formSchema);
        $schema = $adapter->getSchema();

        expect($schema)->toBeInstanceOf(FormSchemaData::class);
        expect($schema->sections->count())->toBe(1);

        $section = $schema->sections->first();
        expect($section->fields->count())->toBe(2);

        // Verify select field has options
        $selectField = $section->fields->toCollection()->firstWhere('code', 'select_field');
        expect($selectField->options->count())->toBe(2);
    });

    it('provides all fields for visibility conditions', function (): void {
        $formSchema = [
            'schema' => [
                'sections' => [
                    [
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Test Section',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            [
                                'id' => 'field-1',
                                'code' => 'first_field',
                                'type' => 'text',
                                'label' => 'First Field',
                                'sortOrder' => 0,
                                'active' => true,
                                'validationRules' => [],
                                'settings' => [],
                                'options' => [],
                            ],
                            [
                                'id' => 'field-2',
                                'code' => 'second_field',
                                'type' => 'select',
                                'label' => 'Second Field',
                                'sortOrder' => 1,
                                'active' => true,
                                'validationRules' => [],
                                'settings' => [],
                                'options' => [
                                    ['value' => 'Option A', 'sortOrder' => 0],
                                    ['value' => 'Option B', 'sortOrder' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $adapter = FormSchemaAdapter::fromJson($formSchema);
        $schema = $adapter->getSchema();
        $allFields = $schema->getAllFields();

        expect($allFields->count())->toBe(2);
        expect($allFields->first()->label)->toBe('First Field');
        expect($allFields->last()->label)->toBe('Second Field');

        // Active fields can be used in visibility conditions
        $activeFields = $allFields->toCollection()->filter(fn ($field): bool => $field->active);
        expect($activeFields->count())->toBe(2);
    });

    it('has hasForm return false in standalone mode', function (): void {
        $adapter = FormSchemaAdapter::fromJson([
            'schema' => ['sections' => []],
        ]);

        expect($adapter->hasForm())->toBeFalse();
        expect($adapter->getForm())->toBeNull();
    });
});
