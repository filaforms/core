<?php

declare(strict_types=1);

use FilaForms\Core\Livewire\LiveFormPreview;
use Livewire\Livewire;

mutates(LiveFormPreview::class);

function liveFormPreviewMountSchema(): array
{
    return [
        'id' => 'mount_fill_001',
        'name' => 'Mount Fill Form',
        'description' => 'Verifies state path keys are initialized on mount',
        'settings' => [
            'experience' => [
                'display_mode' => 'simple',
            ],
        ],
        'schema' => [
            'sections' => [
                [
                    'id' => 'sec_feedback',
                    'code' => 'feedback',
                    'name' => 'Feedback',
                    'type' => 'section',
                    'active' => true,
                    'sortOrder' => 0,
                    'settings' => [],
                    'fields' => [
                        [
                            'id' => 'fld_comments',
                            'code' => 'feedback_comments',
                            'type' => 'textarea',
                            'label' => 'Comments',
                            'description' => null,
                            'placeholder' => null,
                            'sortOrder' => 0,
                            'active' => true,
                            'width' => '100',
                            'options' => [],
                            'validationRules' => [],
                            'visibility' => [
                                'mode' => 'always_visible',
                                'logic' => 'all',
                                'conditions' => null,
                                'always_save' => false,
                            ],
                            'settings' => [
                                'visible_in_list' => true,
                                'visible_in_view' => true,
                                'encrypted' => false,
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];
}

test('LiveFormPreview initializes custom_fields keys on mount so Alpine entangle paths resolve', function (): void {
    $component = Livewire::test(LiveFormPreview::class, [
        'formSchema' => liveFormPreviewMountSchema(),
    ]);

    $data = $component->get('data');

    expect($data)
        ->toBeArray()
        ->toHaveKey('custom_fields')
        ->and($data['custom_fields'])->toHaveKey('feedback_comments');
});

test('LiveFormPreview hydrates Select field default into custom_fields state', function (): void {
    $schema = [
        'id' => 'mount_default_001',
        'name' => 'Mount Default Form',
        'description' => 'Verifies default values populate into the form state on mount',
        'settings' => [
            'experience' => ['display_mode' => 'simple'],
        ],
        'schema' => [
            'sections' => [[
                'id' => 'sec_main',
                'code' => 'main',
                'name' => 'Main',
                'type' => 'section',
                'active' => true,
                'sortOrder' => 0,
                'settings' => [],
                'fields' => [[
                    'id' => 'fld_select',
                    'code' => 'select_default',
                    'type' => 'select',
                    'label' => 'Select',
                    'description' => null,
                    'placeholder' => null,
                    'sortOrder' => 0,
                    'active' => true,
                    'width' => '100',
                    'options' => [
                        ['value' => 'a', 'label' => 'A', 'sortOrder' => 0],
                        ['value' => 'b', 'label' => 'B', 'sortOrder' => 1],
                    ],
                    'default' => ['b'],
                    'validationRules' => [],
                    'visibility' => [
                        'mode' => 'always_visible',
                        'logic' => 'all',
                        'conditions' => null,
                        'always_save' => false,
                    ],
                    'settings' => [
                        'visible_in_list' => true,
                        'visible_in_view' => true,
                        'encrypted' => false,
                    ],
                ]],
            ]],
        ],
    ];

    $component = Livewire::test(LiveFormPreview::class, [
        'formSchema' => $schema,
    ]);

    $data = $component->get('data');

    expect($data['custom_fields']['select_default'] ?? null)->toBe('b');
});

test('LiveFormPreview hydrates text field default into custom_fields state', function (): void {
    $schema = [
        'id' => 'mount_default_text',
        'name' => 'Text Default Form',
        'description' => 'Verifies text default populates into form state',
        'settings' => ['experience' => ['display_mode' => 'simple']],
        'schema' => [
            'sections' => [[
                'id' => 'sec_main',
                'code' => 'main',
                'name' => 'Main',
                'type' => 'section',
                'active' => true,
                'sortOrder' => 0,
                'settings' => [],
                'fields' => [[
                    'id' => 'fld_text',
                    'code' => 'text_default',
                    'type' => 'text',
                    'label' => 'Text',
                    'description' => null,
                    'placeholder' => null,
                    'sortOrder' => 0,
                    'active' => true,
                    'width' => '100',
                    'options' => [],
                    'default' => ['hello world'],
                    'validationRules' => [],
                    'visibility' => [
                        'mode' => 'always_visible',
                        'logic' => 'all',
                        'conditions' => null,
                        'always_save' => false,
                    ],
                    'settings' => [
                        'visible_in_list' => true,
                        'visible_in_view' => true,
                        'encrypted' => false,
                    ],
                ]],
            ]],
        ],
    ];

    $component = Livewire::test(LiveFormPreview::class, [
        'formSchema' => $schema,
    ]);

    expect($component->get('data')['custom_fields']['text_default'] ?? null)->toBe('hello world');
});

test('LiveFormPreview hydrates multi-select field default into custom_fields state', function (): void {
    $schema = [
        'id' => 'mount_default_multi',
        'name' => 'Multi Default Form',
        'description' => 'Verifies multi-select default populates as array',
        'settings' => ['experience' => ['display_mode' => 'simple']],
        'schema' => [
            'sections' => [[
                'id' => 'sec_main',
                'code' => 'main',
                'name' => 'Main',
                'type' => 'section',
                'active' => true,
                'sortOrder' => 0,
                'settings' => [],
                'fields' => [[
                    'id' => 'fld_multi',
                    'code' => 'multi_default',
                    'type' => 'multi-select',
                    'label' => 'Multi',
                    'description' => null,
                    'placeholder' => null,
                    'sortOrder' => 0,
                    'active' => true,
                    'width' => '100',
                    'options' => [
                        ['value' => 'a', 'label' => 'A', 'sortOrder' => 0],
                        ['value' => 'b', 'label' => 'B', 'sortOrder' => 1],
                        ['value' => 'c', 'label' => 'C', 'sortOrder' => 2],
                    ],
                    'default' => ['a', 'c'],
                    'validationRules' => [],
                    'visibility' => [
                        'mode' => 'always_visible',
                        'logic' => 'all',
                        'conditions' => null,
                        'always_save' => false,
                    ],
                    'settings' => [
                        'visible_in_list' => true,
                        'visible_in_view' => true,
                        'encrypted' => false,
                    ],
                ]],
            ]],
        ],
    ];

    $component = Livewire::test(LiveFormPreview::class, [
        'formSchema' => $schema,
    ]);

    expect($component->get('data')['custom_fields']['multi_default'] ?? null)->toBe(['a', 'c']);
});

test('LiveFormPreview hydrates checkbox field default into custom_fields state', function (): void {
    $schema = [
        'id' => 'mount_default_check',
        'name' => 'Checkbox Default Form',
        'description' => 'Verifies boolean default populates as bool',
        'settings' => ['experience' => ['display_mode' => 'simple']],
        'schema' => [
            'sections' => [[
                'id' => 'sec_main',
                'code' => 'main',
                'name' => 'Main',
                'type' => 'section',
                'active' => true,
                'sortOrder' => 0,
                'settings' => [],
                'fields' => [[
                    'id' => 'fld_check',
                    'code' => 'check_default',
                    'type' => 'checkbox',
                    'label' => 'Check',
                    'description' => null,
                    'placeholder' => null,
                    'sortOrder' => 0,
                    'active' => true,
                    'width' => '100',
                    'options' => [],
                    'default' => ['1'],
                    'validationRules' => [],
                    'visibility' => [
                        'mode' => 'always_visible',
                        'logic' => 'all',
                        'conditions' => null,
                        'always_save' => false,
                    ],
                    'settings' => [
                        'visible_in_list' => true,
                        'visible_in_view' => true,
                        'encrypted' => false,
                    ],
                ]],
            ]],
        ],
    ];

    $component = Livewire::test(LiveFormPreview::class, [
        'formSchema' => $schema,
    ]);

    expect($component->get('data')['custom_fields']['check_default'] ?? null)->toBeTrue();
});
