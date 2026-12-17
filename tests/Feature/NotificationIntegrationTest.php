<?php

use FilaForms\Core\Actions\ProcessFormSubmissionAction;
use FilaForms\Core\Livewire\FormRenderer;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

mutates(FormRenderer::class);

uses(RefreshDatabase::class);

test('shows filament notification when submission limit is reached', function (): void {
    $form = Form::factory()->active()->create([
        'settings' => [
            'validation' => [
                'enableCaptcha' => false,
            ],
            'experience' => [
                'onePerPerson' => false,
                'maxSubmissions' => 1,
                'successMessage' => 'Thank you for your submission!',
            ],
        ],
    ]);

    FormSubmission::factory()->create([
        'form_id' => $form->id,
    ]);

    Livewire::test(FormRenderer::class, ['formRecord' => $form])
        ->call('submit')
        ->assertNotified(__('filaforms::public.messages.errors.submission_limit_reached'));
});

test('dispatches a success event for a valid submission', function (): void {
    $form = Form::factory()->active()->create([
        'form_schema' => [
            'sections' => [
                [
                    'id' => 'section-1',
                    'name' => 'Test Section',
                    'code' => 'test_section',
                    'type' => 'section',
                    'active' => true,
                    'fields' => [
                        [
                            'id' => 'field-1',
                            'code' => 'name',
                            'type' => 'text',
                            'label' => 'Name',
                            'active' => true,
                            'width' => '100',
                            'sortOrder' => 1,
                            'validationRules' => [
                                ['name' => 'required', 'parameters' => []],
                            ],
                            'settings' => [],
                        ],
                    ],
                ],
            ],
        ],
        'settings' => [
            'validation' => [
                'enableCaptcha' => false,
            ],
            'experience' => [
                'onePerPerson' => false,
                'successMessage' => 'Thank you for your submission!',
            ],
        ],
    ]);

    Livewire::test(FormRenderer::class, ['formRecord' => $form])
        ->set('data.custom_fields.name', 'John Doe')
        ->call('submit')
        ->assertDispatched(
            'form-submitted',
            fn (string $event, array $params): bool => ($params[0]['success'] ?? false) === true,
        );

    expect(FormSubmission::count())->toBe(1);
});

test('shows error notification for processing failures', function (): void {
    $form = Form::factory()->active()->create([
        'form_schema' => [
            'sections' => [
                [
                    'id' => 'section-1',
                    'name' => 'Test Section',
                    'code' => 'test_section',
                    'type' => 'section',
                    'active' => true,
                    'fields' => [
                        [
                            'id' => 'field-1',
                            'code' => 'name',
                            'type' => 'text',
                            'label' => 'Name',
                            'active' => true,
                            'width' => '100',
                            'sortOrder' => 1,
                            'validationRules' => [
                                ['name' => 'required', 'parameters' => []],
                            ],
                            'settings' => [],
                        ],
                    ],
                ],
            ],
        ],
        'settings' => [
            'validation' => [
                'enableCaptcha' => false,
            ],
            'experience' => [
                'onePerPerson' => false,
                'successMessage' => 'Thank you for your submission!',
            ],
        ],
    ]);

    $this->mock(ProcessFormSubmissionAction::class)
        ->shouldReceive('execute')
        ->andThrow(new Exception('Database error'));

    Livewire::test(FormRenderer::class, ['formRecord' => $form])
        ->set('data.custom_fields.name', 'John Doe')
        ->call('submit')
        ->assertNotified();
});
