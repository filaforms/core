<?php

declare(strict_types=1);

use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Livewire\FormRenderer;
use FilaForms\Core\Models\Form;
use Livewire\Livewire;

describe('FormRenderer Prefill', function (): void {

    it('accepts initialData parameter and prefills form fields in standalone mode', function (): void {
        $formSchema = [
            'schema' => [
                'sections' => [
                    [
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Contact Info',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            [
                                'id' => 'field-name',
                                'code' => 'full_name',
                                'type' => 'text',
                                'label' => 'Full Name',
                                'sortOrder' => 0,
                                'active' => true,
                                'validationRules' => [],
                                'settings' => [],
                                'options' => [],
                            ],
                            [
                                'id' => 'field-email',
                                'code' => 'email',
                                'type' => 'email',
                                'label' => 'Email',
                                'sortOrder' => 1,
                                'active' => true,
                                'validationRules' => [],
                                'settings' => [],
                                'options' => [],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $initialData = [
            'full_name' => 'Gideon Appoh',
            'email' => 'gideon@example.com',
        ];

        $component = Livewire::test(FormRenderer::class, [
            'formSchema' => $formSchema,
            'initialData' => $initialData,
        ]);

        $component->assertSet('data.custom_fields.full_name', 'Gideon Appoh')
            ->assertSet('data.custom_fields.email', 'gideon@example.com');
    });

    it('works without initialData (backward compatible)', function (): void {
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
                                'code' => 'name',
                                'type' => 'text',
                                'label' => 'Name',
                                'sortOrder' => 0,
                                'active' => true,
                                'validationRules' => [],
                                'settings' => [],
                                'options' => [],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $component = Livewire::test(FormRenderer::class, [
            'formSchema' => $formSchema,
        ]);

        $component->assertOk()
            ->assertSet('data.custom_fields.name', null);
    });

    it('prefills form with database-backed Form record', function (): void {
        $form = Form::factory()->create([
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    [
                        'id' => 'section-1',
                        'code' => 'section-1',
                        'name' => 'Info',
                        'type' => 'section',
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => [
                            [
                                'id' => 'field-1',
                                'code' => 'company',
                                'type' => 'text',
                                'label' => 'Company',
                                'sortOrder' => 0,
                                'active' => true,
                                'validationRules' => [],
                                'settings' => [],
                                'options' => [],
                            ],
                        ],
                    ],
                ],
            ]),
        ]);

        $component = Livewire::test(FormRenderer::class, [
            'formRecord' => $form,
            'initialData' => ['company' => 'Acme Corp'],
        ]);

        $component->assertSet('data.custom_fields.company', 'Acme Corp');
    });
});
