<?php

declare(strict_types=1);

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Livewire\FormRenderer;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Support\FileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\LaravelData\DataCollection;

mutates(FileStorage::class);

function createFormWithFileUpload(): Form
{
    return Form::factory()->create([
        'name' => 'File Upload Test Form',
        'active' => true,
        'form_schema' => new FormSchemaData(
            sections: new DataCollection(FormSectionData::class, [
                new FormSectionData(
                    name: 'Main',
                    code: 'main',
                    fields: new DataCollection(FormFieldData::class, [
                        new FormFieldData(
                            id: 'field_name_id',
                            code: 'full_name',
                            type: 'text',
                            label: 'Full Name',
                            description: null,
                            placeholder: null,
                            validationRules: new DataCollection(ValidationRuleData::class, []),
                            settings: new FormFieldSettingsData,
                            width: '100',
                            sortOrder: 0,
                            active: true,
                            options: new DataCollection(FormFieldOptionData::class, []),
                        ),
                        new FormFieldData(
                            id: 'field_file_id',
                            code: 'resume',
                            type: 'file-upload',
                            label: 'Resume',
                            description: null,
                            placeholder: null,
                            validationRules: new DataCollection(ValidationRuleData::class, []),
                            settings: new FormFieldSettingsData,
                            width: '100',
                            sortOrder: 1,
                            active: true,
                            options: new DataCollection(FormFieldOptionData::class, []),
                        ),
                    ]),
                ),
            ]),
        ),
    ]);
}

describe('File upload stores structured data via Livewire submission', function (): void {
    it('stores original filename in structured format after upload and submit', function (): void {
        Storage::fake('local');

        $form = createFormWithFileUpload();
        $file = UploadedFile::fake()->create('my-important-report.pdf', 100, 'application/pdf');

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.full_name', 'John Doe')
            ->set('data.custom_fields.resume', $file)
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        $submission = $form->submissions()->latest()->first();

        expect($submission)->not->toBeNull();

        $fileData = $submission->data['custom_fields']['resume'];

        expect($fileData)->toBeArray()
            ->and($fileData)->toHaveKeys(['key', 'original_name', 'mime_type'])
            ->and($fileData['original_name'])->toBe('my-important-report.pdf')
            ->and($fileData['mime_type'])->toBe('application/pdf')
            ->and($fileData['key'])->toContain((string) $form->id);

        $fullPath = app(FileStorage::class)->fullPath($fileData['key'], $form->id);
        Storage::disk('local')->assertExists($fullPath);
    });

    it('stores text fields normally alongside file upload', function (): void {
        Storage::fake('local');

        $form = createFormWithFileUpload();
        $file = UploadedFile::fake()->image('photo.png');

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.full_name', 'Jane Smith')
            ->set('data.custom_fields.resume', $file)
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        $submission = $form->submissions()->latest()->first();
        $data = $submission->data['custom_fields'];

        expect($data['full_name'])->toBe('Jane Smith')
            ->and($data['resume'])->toBeArray()
            ->and($data['resume']['original_name'])->toBe('photo.png');
    });

    it('submits form without file upload field filled', function (): void {
        $form = createFormWithFileUpload();

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.full_name', 'No File User')
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        $submission = $form->submissions()->latest()->first();

        expect($submission)->not->toBeNull()
            ->and($submission->data['custom_fields']['full_name'])->toBe('No File User');
    });

    it('drops a file path the browser sends instead of an upload', function (array $path): void {
        Storage::fake('local');
        Storage::disk('local')->put('form-submissions/other-form/secret.pdf', 'secret');

        $form = createFormWithFileUpload();

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.full_name', 'Mallory')
            ->set('data.custom_fields.resume', $path)
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        expect($form->submissions()->sole()->data['custom_fields']['resume'] ?? null)->toBeNull();
    })->with([
        'traversal path in state' => [['a' => '../other-form/secret.pdf']],
        'existing path in state' => [['a' => 'form-submissions/other-form/secret.pdf']],
    ]);
});
