<?php

declare(strict_types=1);

use FilaForms\Core\Data\Experience\FormExperienceData;
use FilaForms\Core\Data\Experience\FormSettingsData;
use FilaForms\Core\Enums\DisplayMode;
use FilaForms\Core\Livewire\FormRenderer;
use FilaForms\Core\Models\Form;

mutates(FormRenderer::class);

test('FormExperienceData handles string format for successMessage', function (): void {
    $data = FormExperienceData::from([
        'success_message' => '<p>Thank you for your submission!</p>',
        'display_mode' => DisplayMode::SIMPLE,
    ]);

    expect($data->successMessage)->toBe('<p>Thank you for your submission!</p>')
        ->and($data->getSuccessMessage())->toContain('Thank you for your submission!');
});

test('FormExperienceData handles array format from RichEditor json storage', function (): void {
    // RichEditor with ->json() returns an array structure
    $richEditorJsonData = [
        'type' => 'doc',
        'content' => [
            [
                'type' => 'paragraph',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => 'Thank you for your submission!',
                    ],
                ],
            ],
        ],
    ];

    $data = FormExperienceData::from([
        'success_message' => $richEditorJsonData,
        'display_mode' => DisplayMode::SIMPLE,
    ]);

    // The cast converts array to JSON string for storage
    expect($data->successMessage)->toBeString()
        ->and($data->successMessage)->toContain('"type":"doc"')
        ->and($data->getSuccessMessage())->toContain('Thank you for your submission!');
});

test('FormExperienceData handles null successMessage', function (): void {
    $data = FormExperienceData::from([
        'success_message' => null,
        'display_mode' => DisplayMode::SIMPLE,
    ]);

    expect($data->successMessage)->toBeNull()
        ->and($data->getSuccessMessage())->toBe(__('filaforms::public.messages.success.default'));
});

test('Form model can save and retrieve FormSettingsData with array successMessage', function (): void {
    $richEditorJsonData = [
        'type' => 'doc',
        'content' => [
            [
                'type' => 'paragraph',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => 'Form submitted successfully!',
                    ],
                ],
            ],
        ],
    ];

    $form = Form::factory()->create([
        'settings' => FormSettingsData::from([
            'experience' => FormExperienceData::from([
                'success_message' => $richEditorJsonData,
                'display_mode' => DisplayMode::SIMPLE,
            ]),
        ]),
    ]);

    // Refresh from database
    $form = $form->fresh();

    // The cast converts array to JSON string, which is then stored and retrieved
    expect($form->settings->experience->successMessage)->toBeString()
        ->and($form->settings->experience->successMessage)->toContain('"type":"doc"')
        ->and($form->settings->experience->getSuccessMessage())->toContain('Form submitted successfully!');
});

test('FormExperienceData handles empty string successMessage', function (): void {
    $data = FormExperienceData::from([
        'success_message' => '',
        'display_mode' => DisplayMode::SIMPLE,
    ]);

    expect($data->successMessage)->toBe('')
        ->and($data->getSuccessMessage())->toBe(__('filaforms::public.messages.success.default'));
});

test('FormExperienceData extracts text from complex RichEditor JSON structure', function (): void {
    $complexJsonData = [
        'type' => 'doc',
        'content' => [
            [
                'type' => 'heading',
                'attrs' => ['level' => 2],
                'content' => [
                    [
                        'type' => 'text',
                        'text' => 'Success!',
                    ],
                ],
            ],
            [
                'type' => 'paragraph',
                'content' => [
                    [
                        'type' => 'text',
                        'marks' => [['type' => 'bold']],
                        'text' => 'Thank you',
                    ],
                    [
                        'type' => 'text',
                        'text' => ' for your submission.',
                    ],
                ],
            ],
        ],
    ];

    $data = FormExperienceData::from([
        'success_message' => $complexJsonData,
        'display_mode' => DisplayMode::SIMPLE,
    ]);

    $message = $data->getSuccessMessage();

    expect($message)
        ->toContain('Success!')
        ->toContain('Thank you')
        ->toContain('for your submission');
});
