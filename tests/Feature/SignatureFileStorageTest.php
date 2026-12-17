<?php

declare(strict_types=1);

use FilaForms\Core\Actions\ProcessFormSubmissionAction;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Support\FileStorage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\LaravelData\DataCollection;

mutates(FileStorage::class);

function createFormWithSignatureField(): Form
{
    return Form::factory()->create([
        'name' => 'Signature Test Form',
        'form_schema' => FormSchemaData::from([
            'sections' => [
                FormSectionData::from([
                    'id' => Str::ulid()->toString(),
                    'name' => 'Signature Section',
                    'code' => 'signature_section',
                    'type' => 'section',
                    'description' => null,
                    'settings' => [],
                    'sortOrder' => 0,
                    'active' => true,
                    'fields' => new DataCollection(FormFieldData::class, [
                        FormFieldData::from([
                            'id' => Str::ulid()->toString(),
                            'code' => 'customer_signature',
                            'type' => 'signature',
                            'label' => 'Signature',
                            'description' => null,
                            'placeholder' => null,
                            'validationRules' => new DataCollection(ValidationRuleData::class, []),
                            'settings' => new FormFieldSettingsData,
                            'visibilityConditions' => [],
                            'width' => '100',
                            'sortOrder' => 0,
                            'active' => true,
                            'options' => [],
                        ]),
                    ]),
                ]),
            ],
            'settings' => [],
            'version' => '1.0',
        ]),
    ]);
}

describe('Signature file storage', function (): void {
    it('converts base64 signature to stored file on submission', function (): void {
        Storage::fake('local');

        $form = createFormWithSignatureField();

        $base64Signature = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $action = app(ProcessFormSubmissionAction::class);
        $submission = $action->execute($form, [
            'custom_fields' => [
                'customer_signature' => $base64Signature,
            ],
        ]);

        $storedValue = $submission->data['custom_fields']['customer_signature'];

        expect($storedValue)->toBeArray()
            ->and($storedValue)->toHaveKeys(['key', 'original_name', 'mime_type'])
            ->and($storedValue['key'])->toContain((string) $form->id)
            ->and($storedValue['key'])->toEndWith('.png')
            ->and($storedValue['original_name'])->toBe('signature.png')
            ->and($storedValue['mime_type'])->toBe('image/png');

        $fullPath = sprintf('form-submissions/%s/%s', $form->id, basename($storedValue['key']));
        Storage::disk('local')->assertExists($fullPath);
    });

    it('leaves non-signature fields untouched', function (): void {
        Storage::fake('local');

        $form = Form::factory()->create([
            'name' => 'Mixed Form',
            'form_schema' => FormSchemaData::from([
                'sections' => [
                    FormSectionData::from([
                        'id' => Str::ulid()->toString(),
                        'name' => 'Main',
                        'code' => 'main',
                        'type' => 'section',
                        'description' => null,
                        'settings' => [],
                        'sortOrder' => 0,
                        'active' => true,
                        'fields' => new DataCollection(FormFieldData::class, [
                            FormFieldData::from([
                                'id' => Str::ulid()->toString(),
                                'code' => 'full_name',
                                'type' => 'text',
                                'label' => 'Name',
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'visibilityConditions' => [],
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'options' => [],
                            ]),
                        ]),
                    ]),
                ],
                'settings' => [],
                'version' => '1.0',
            ]),
        ]);

        $action = app(ProcessFormSubmissionAction::class);
        $submission = $action->execute($form, [
            'custom_fields' => [
                'full_name' => 'John Doe',
            ],
        ]);

        expect($submission->data['custom_fields']['full_name'])->toBe('John Doe');
    });

    it('skips signature processing when value is not base64', function (): void {
        Storage::fake('local');

        $form = createFormWithSignatureField();

        $existingPath = 'form-submissions/1/customer_signature/existing.png';

        $action = app(ProcessFormSubmissionAction::class);
        $submission = $action->execute($form, [
            'custom_fields' => [
                'customer_signature' => $existingPath,
            ],
        ]);

        expect($submission->data['custom_fields']['customer_signature'])->toBe($existingPath);
    });

    it('rejects malformed base64 data gracefully', function (): void {
        Storage::fake('local');

        $form = createFormWithSignatureField();

        $malformedBase64 = 'data:image/png;base64,!!!NOT_VALID_BASE64!!!';

        $action = app(ProcessFormSubmissionAction::class);
        $submission = $action->execute($form, [
            'custom_fields' => [
                'customer_signature' => $malformedBase64,
            ],
        ]);

        expect($submission->data['custom_fields']['customer_signature'])->toBe($malformedBase64);
    });

    it('rejects non-image content disguised as image', function (): void {
        Storage::fake('local');

        $form = createFormWithSignatureField();

        $fakeImage = 'data:image/png;base64,'.base64_encode('this is not an image');

        $action = app(ProcessFormSubmissionAction::class);
        $submission = $action->execute($form, [
            'custom_fields' => [
                'customer_signature' => $fakeImage,
            ],
        ]);

        expect($submission->data['custom_fields']['customer_signature'])->toBe($fakeImage);
    });

    it('handles empty signature field gracefully', function (): void {
        Storage::fake('local');

        $form = createFormWithSignatureField();

        $action = app(ProcessFormSubmissionAction::class);
        $submission = $action->execute($form, [
            'custom_fields' => [
                'customer_signature' => null,
            ],
        ]);

        expect($submission->data['custom_fields']['customer_signature'])->toBeNull();
    });
});
