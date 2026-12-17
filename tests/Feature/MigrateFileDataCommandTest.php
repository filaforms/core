<?php

declare(strict_types=1);

use FilaForms\Core\Commands\MigrateFileDataCommand;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use Illuminate\Support\Str;
use Spatie\LaravelData\DataCollection;

mutates(MigrateFileDataCommand::class);

function createFormWithFileField(string $fieldCode, string $fieldType = 'file-upload'): Form
{
    return Form::factory()->create([
        'form_schema' => new FormSchemaData(
            sections: new DataCollection(FormSectionData::class, [
                new FormSectionData(
                    name: 'Main',
                    code: 'main',
                    fields: new DataCollection(FormFieldData::class, [
                        new FormFieldData(
                            id: Str::ulid()->toString(),
                            code: $fieldCode,
                            type: $fieldType,
                            label: ucfirst($fieldCode),
                            description: null,
                            placeholder: null,
                            validationRules: new DataCollection(ValidationRuleData::class, []),
                            settings: new FormFieldSettingsData,
                            width: '100',
                            sortOrder: 0,
                            active: true,
                            options: new DataCollection(FormFieldOptionData::class, []),
                        ),
                    ]),
                ),
            ]),
        ),
    ]);
}

test('outputs info when no submissions exist', function (): void {
    $this->artisan('filaforms:migrate-file-data')
        ->expectsOutputToContain('No submissions found')
        ->assertSuccessful();
});

test('outputs info when no forms have file fields', function (): void {
    $form = Form::factory()->create();

    FormSubmission::factory()->create([
        'form_id' => $form->id,
        'data' => ['custom_fields' => ['name' => 'John']],
    ]);

    $this->artisan('filaforms:migrate-file-data')
        ->expectsOutputToContain('No forms with file upload or signature fields')
        ->assertSuccessful();
});

test('migrates plain string file values to structured format', function (): void {
    $form = createFormWithFileField('resume', 'file-upload');

    $submission = FormSubmission::factory()->create([
        'form_id' => $form->id,
        'data' => [
            'custom_fields' => [
                'resume' => 'uploads/resume-abc123.pdf',
            ],
        ],
    ]);

    $this->artisan('filaforms:migrate-file-data')
        ->assertSuccessful();

    $submission->refresh();
    $fileData = $submission->data['custom_fields']['resume'];

    expect($fileData)->toBeArray()
        ->and($fileData['key'])->toBe('uploads/resume-abc123.pdf')
        ->and($fileData['original_name'])->toBe('resume-abc123.pdf')
        ->and($fileData['mime_type'])->toBeNull();
});

test('skips already-migrated structured data', function (): void {
    $form = createFormWithFileField('doc', 'file-upload');

    $structured = [
        'key' => 'uploads/file.pdf',
        'original_name' => 'my-file.pdf',
        'mime_type' => 'application/pdf',
    ];

    $submission = FormSubmission::factory()->create([
        'form_id' => $form->id,
        'data' => ['custom_fields' => ['doc' => $structured]],
    ]);

    $this->artisan('filaforms:migrate-file-data')
        ->assertSuccessful();

    $submission->refresh();

    expect($submission->data['custom_fields']['doc'])->toBe($structured);
});

test('dry run does not modify data', function (): void {
    $form = createFormWithFileField('attachment', 'file-upload');

    $submission = FormSubmission::factory()->create([
        'form_id' => $form->id,
        'data' => ['custom_fields' => ['attachment' => 'uploads/old-file.pdf']],
    ]);

    $this->artisan('filaforms:migrate-file-data', ['--dry-run' => true])
        ->expectsOutputToContain('Dry run complete')
        ->assertSuccessful();

    $submission->refresh();

    expect($submission->data['custom_fields']['attachment'])->toBe('uploads/old-file.pdf');
});

test('migrates signature field values', function (): void {
    $form = createFormWithFileField('sig', 'signature');

    $submission = FormSubmission::factory()->create([
        'form_id' => $form->id,
        'data' => ['custom_fields' => ['sig' => 'signatures/sig-xyz.png']],
    ]);

    $this->artisan('filaforms:migrate-file-data')
        ->assertSuccessful();

    $submission->refresh();
    $sigData = $submission->data['custom_fields']['sig'];

    expect($sigData)->toBeArray()
        ->and($sigData['key'])->toBe('signatures/sig-xyz.png');
});

test('handles submissions with empty file values', function (): void {
    $form = createFormWithFileField('optional_file', 'file-upload');

    $submission = FormSubmission::factory()->create([
        'form_id' => $form->id,
        'data' => ['custom_fields' => ['optional_file' => '']],
    ]);

    $this->artisan('filaforms:migrate-file-data')
        ->assertSuccessful();

    $submission->refresh();

    expect($submission->data['custom_fields']['optional_file'])->toBe('');
});
