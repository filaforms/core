<?php

declare(strict_types=1);

use FilaForms\Core\Enums\FormEventType;
use FilaForms\Core\FilaForms;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormEvent;
use FilaForms\Core\Models\FormSubmission;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

mutates(FilaForms::class);

test('Form model does not use hardcoded FormSubmission class in relations', function (): void {
    $sourceCode = file_get_contents(__DIR__.'/../../src/Models/Form.php');

    // Check that the submissions() method uses FilaForms::submissionModel() instead of FormSubmission::class
    expect($sourceCode)->not()->toContain('$this->hasMany(FormSubmission::class)');
});

test('Form model does not use hardcoded FormEvent class in relations', function (): void {
    $sourceCode = file_get_contents(__DIR__.'/../../src/Models/Form.php');

    // Check that the events() method uses FilaForms::eventModel() instead of FormEvent::class
    expect($sourceCode)->not()->toContain('$this->hasMany(FormEvent::class)');
});

test('FormSubmission model does not use hardcoded Form class in relations', function (): void {
    $sourceCode = file_get_contents(__DIR__.'/../../src/Models/FormSubmission.php');

    // Check that the form() method uses FilaForms::formModel() instead of Form::class
    expect($sourceCode)->not()->toContain('$this->belongsTo(Form::class)');
});

test('FormEvent model does not use hardcoded Form class in relations', function (): void {
    $sourceCode = file_get_contents(__DIR__.'/../../src/Models/FormEvent.php');

    // Check that the form() method uses FilaForms::formModel() instead of Form::class
    expect($sourceCode)->not()->toContain('$this->belongsTo(Form::class)');
});

test('Form model submissions relation uses configured submission model', function (): void {
    $form = Form::factory()->create();

    $relation = $form->submissions();

    expect($relation)->toBeInstanceOf(HasMany::class)
        ->and($relation->getRelated())->toBeInstanceOf(FilaForms::submissionModel());
});

test('Form model events relation uses configured event model', function (): void {
    $form = Form::factory()->create();

    $relation = $form->events();

    expect($relation)->toBeInstanceOf(HasMany::class)
        ->and($relation->getRelated())->toBeInstanceOf(FilaForms::eventModel());
});

test('FormSubmission model form relation uses configured form model', function (): void {
    $form = Form::factory()->create();
    $submission = FormSubmission::factory()->create(['form_id' => $form->id]);

    $relation = $submission->form();

    expect($relation)->toBeInstanceOf(BelongsTo::class)
        ->and($relation->getRelated())->toBeInstanceOf(FilaForms::formModel());
});

test('FormEvent model form relation uses configured form model', function (): void {
    $form = Form::factory()->create();
    $event = FormEvent::create([
        'form_id' => $form->id,
        'event' => FormEventType::VIEW,
        'session_fingerprint' => 'test-fingerprint',
    ]);

    $relation = $event->form();

    expect($relation)->toBeInstanceOf(BelongsTo::class)
        ->and($relation->getRelated())->toBeInstanceOf(FilaForms::formModel());
});

test('Form model can work with custom submission model', function (): void {
    // Create a form
    $form = Form::factory()->create();

    // Create submissions
    FormSubmission::factory()->count(3)->create(['form_id' => $form->id]);

    // The relation should return the correct model instances
    $submissions = $form->submissions()->get();

    expect($submissions)->toHaveCount(3)
        ->and($submissions->first())->toBeInstanceOf(FilaForms::submissionModel());
});

test('Form model can work with custom event model', function (): void {
    // Create a form
    $form = Form::factory()->create();

    // Create events
    foreach (range(1, 3) as $i) {
        FormEvent::create([
            'form_id' => $form->id,
            'event' => FormEventType::VIEW,
            'session_fingerprint' => 'test-fingerprint-'.$i,
        ]);
    }

    // The relation should return the correct model instances
    $events = $form->events()->get();

    expect($events)->toHaveCount(3)
        ->and($events->first())->toBeInstanceOf(FilaForms::eventModel());
});

test('FormSubmission can access form through configured model', function (): void {
    $form = Form::factory()->create(['name' => 'Test Form']);
    $submission = FormSubmission::factory()->create(['form_id' => $form->id]);

    $relatedForm = $submission->form;

    expect($relatedForm)->toBeInstanceOf(FilaForms::formModel())
        ->and($relatedForm->name)->toBe('Test Form');
});

test('FormEvent can access form through configured model', function (): void {
    $form = Form::factory()->create(['name' => 'Test Form']);
    $event = FormEvent::create([
        'form_id' => $form->id,
        'event' => FormEventType::START,
        'session_fingerprint' => 'test-fingerprint',
    ]);

    $relatedForm = $event->form;

    expect($relatedForm)->toBeInstanceOf(FilaForms::formModel())
        ->and($relatedForm->name)->toBe('Test Form');
});
