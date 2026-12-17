<?php

declare(strict_types=1);

use FilaForms\Core\Filament\Resources\FormResource\Pages\ViewForm;
use FilaForms\Core\Filament\Resources\FormResource\RelationManagers\SubmissionsRelationManager;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

function planForm(): Form
{
    return Form::factory()->create([
        'form_schema' => [
            'sections' => [[
                'id' => 'section-1',
                'code' => 'section-1',
                'name' => 'Plan',
                'sortOrder' => 0,
                'active' => true,
                'fields' => [
                    [
                        'id' => 'field-plan',
                        'code' => 'plan',
                        'type' => 'select',
                        'label' => 'Plan',
                        'sortOrder' => 0,
                        'active' => true,
                        'validationRules' => [],
                        'settings' => [],
                        'options' => [
                            ['value' => 'starter', 'label' => 'Starter', 'sortOrder' => 0],
                            ['value' => 'enterprise', 'label' => 'Enterprise', 'sortOrder' => 1],
                        ],
                    ],
                    [
                        'id' => 'field-tags',
                        'code' => 'interests',
                        'type' => 'multi-select',
                        'label' => 'Interests',
                        'sortOrder' => 1,
                        'active' => true,
                        'validationRules' => [],
                        'settings' => [],
                        'options' => [
                            ['value' => 'billing', 'label' => 'Billing', 'sortOrder' => 0],
                            ['value' => 'support', 'label' => 'Support', 'sortOrder' => 1],
                        ],
                    ],
                ],
            ]],
        ],
    ]);
}

function submissionWith(Form $form, string $plan, array $interests): FormSubmission
{
    return FormSubmission::create([
        'form_id' => $form->id,
        'data' => ['custom_fields' => ['plan' => $plan, 'interests' => $interests]],
    ]);
}

function submissionsTable(Form $form): Testable
{
    return Livewire::test(SubmissionsRelationManager::class, [
        'ownerRecord' => $form,
        'pageClass' => ViewForm::class,
    ])->loadTable();
}

it('filters submissions by a single-choice field value', function (): void {
    $form = planForm();
    $starter = submissionWith($form, 'starter', ['billing']);
    $enterprise = submissionWith($form, 'enterprise', ['support']);

    submissionsTable($form)
        ->assertCanSeeTableRecords([$starter, $enterprise])
        ->filterTable('ff_plan', ['enterprise'])
        ->assertCanSeeTableRecords([$enterprise])
        ->assertCanNotSeeTableRecords([$starter]);
});

it('filters submissions by a value inside a multi-choice field', function (): void {
    $form = planForm();
    $billing = submissionWith($form, 'starter', ['billing']);
    $support = submissionWith($form, 'starter', ['support']);

    submissionsTable($form)
        ->filterTable('ff_interests', ['support'])
        ->assertCanSeeTableRecords([$support])
        ->assertCanNotSeeTableRecords([$billing]);
});

it('ORs multiple selected values', function (): void {
    $form = planForm();
    $starter = submissionWith($form, 'starter', ['billing']);
    $enterprise = submissionWith($form, 'enterprise', ['support']);

    submissionsTable($form)
        ->filterTable('ff_plan', ['starter', 'enterprise'])
        ->assertCanSeeTableRecords([$starter, $enterprise]);
});

it('keeps the existing date and user filters', function (): void {
    $form = planForm();
    $submission = submissionWith($form, 'starter', ['billing']);

    submissionsTable($form)
        ->filterTable('anonymous')
        ->assertCanSeeTableRecords([$submission]);
});

it('narrows the export query to the filtered records', function (): void {
    $form = planForm();
    submissionWith($form, 'starter', ['billing']);
    $enterprise = submissionWith($form, 'enterprise', ['support']);

    submissionsTable($form)
        ->filterTable('ff_plan', ['enterprise'])
        ->assertCanSeeTableRecords([$enterprise])
        ->assertCountTableRecords(1);
});
