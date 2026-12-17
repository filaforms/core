<?php

declare(strict_types=1);

use FilaForms\Core\Actions\ProcessFormSubmissionAction;
use FilaForms\Core\Data\Experience\NotificationConfigData;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\FeatureSystem\FeatureConfigurator;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Core\Support\Features;

mutates(FormSubmission::class);

beforeEach(function (): void {
    Features::setConfigurator(
        FeatureConfigurator::configure()->enable(FilaFormsFeature::SUBMISSION_SEQUENTIAL_NUMBER)
    );
});

afterEach(function (): void {
    Features::reset();
});

it('assigns sequential numbers to new submissions', function (): void {
    $form = Form::factory()->create();

    $action = app(ProcessFormSubmissionAction::class);

    $submission1 = $action->execute($form, ['name' => 'First']);
    $submission2 = $action->execute($form, ['name' => 'Second']);
    $submission3 = $action->execute($form, ['name' => 'Third']);

    expect($submission1->fresh()->number)->toBe(1)
        ->and($submission2->fresh()->number)->toBe(2)
        ->and($submission3->fresh()->number)->toBe(3);
});

it('continues numbering from existing submissions', function (): void {
    $form = Form::factory()->create();

    FormSubmission::create([
        'form_id' => $form->id,
        'data' => ['name' => 'Existing'],
        'number' => 42,
    ]);

    $action = app(ProcessFormSubmissionAction::class);
    $submission = $action->execute($form, ['name' => 'New']);

    expect($submission->fresh()->number)->toBe(43);
});

it('assigns global numbers across different forms', function (): void {
    $form1 = Form::factory()->create();
    $form2 = Form::factory()->create();

    $action = app(ProcessFormSubmissionAction::class);

    $sub1 = $action->execute($form1, ['name' => 'Form1 Sub1']);
    $sub2 = $action->execute($form2, ['name' => 'Form2 Sub1']);
    $sub3 = $action->execute($form1, ['name' => 'Form1 Sub2']);

    expect($sub1->fresh()->number)->toBe(1)
        ->and($sub2->fresh()->number)->toBe(2)
        ->and($sub3->fresh()->number)->toBe(3);
});

it('resolves {submission_number} merge tag in admin email subject', function (): void {
    $form = Form::factory()->create();

    $action = app(ProcessFormSubmissionAction::class);
    $submission = $action->execute($form, ['name' => 'Test']);

    $config = new NotificationConfigData(
        customAdminSubject: true,
        adminSubjectTemplate: 'Submission #{submission_number} on {form_name}',
    );

    $subject = $config->getResolvedSubject($form, $submission->fresh());

    expect($subject)->toBe('Submission #1 on '.$form->name);
});
