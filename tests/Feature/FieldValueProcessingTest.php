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
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\LaravelData\DataCollection;

mutates(FormRenderer::class);

describe('Field value processing via Livewire submission', function (): void {
    it('submits form with mixed field types and processes signature', function (): void {
        Storage::fake('local');

        $form = Form::factory()->create([
            'name' => 'Mixed Fields Form',
            'active' => true,
            'form_schema' => new FormSchemaData(
                sections: new DataCollection(FormSectionData::class, [
                    new FormSectionData(
                        name: 'Main Section',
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
                                id: 'field_email_id',
                                code: 'email_address',
                                type: 'email',
                                label: 'Email',
                                description: null,
                                placeholder: null,
                                validationRules: new DataCollection(ValidationRuleData::class, []),
                                settings: new FormFieldSettingsData,
                                width: '100',
                                sortOrder: 1,
                                active: true,
                                options: new DataCollection(FormFieldOptionData::class, []),
                            ),
                            new FormFieldData(
                                id: 'field_sig_id',
                                code: 'customer_signature',
                                type: 'signature',
                                label: 'Signature',
                                description: null,
                                placeholder: null,
                                validationRules: new DataCollection(ValidationRuleData::class, []),
                                settings: new FormFieldSettingsData,
                                width: '100',
                                sortOrder: 2,
                                active: true,
                                options: new DataCollection(FormFieldOptionData::class, []),
                            ),
                        ]),
                    ),
                ]),
            ),
        ]);

        $base64Signature = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.full_name', 'John Doe')
            ->set('data.custom_fields.email_address', 'john@example.com')
            ->set('data.custom_fields.customer_signature', $base64Signature)
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        $submission = $form->submissions()->latest()->first();

        expect($submission)->not->toBeNull();

        $data = $submission->data['custom_fields'];

        expect($data['full_name'])->toBe('John Doe')
            ->and($data['email_address'])->toBe('john@example.com');

        expect($data['customer_signature'])->toBeArray()
            ->and($data['customer_signature'])->toHaveKeys(['key', 'original_name', 'mime_type'])
            ->and($data['customer_signature']['key'])->toContain((string) $form->id)
            ->and($data['customer_signature']['key'])->toEndWith('.png')
            ->and($data['customer_signature']['original_name'])->toBe('signature.png')
            ->and($data['customer_signature']['mime_type'])->toBe('image/png');

        $fullPath = sprintf('form-submissions/%s/%s', $form->id, basename($data['customer_signature']['key']));
        Storage::disk('local')->assertExists($fullPath);
    });

    it('submits form with only text fields without modification', function (): void {
        $form = Form::factory()->create([
            'name' => 'Text Only Form',
            'active' => true,
            'form_schema' => new FormSchemaData(
                sections: new DataCollection(FormSectionData::class, [
                    new FormSectionData(
                        name: 'Details',
                        code: 'details',
                        fields: new DataCollection(FormFieldData::class, [
                            new FormFieldData(
                                id: 'field_first_id',
                                code: 'first_name',
                                type: 'text',
                                label: 'First Name',
                                description: null,
                                placeholder: null,
                                validationRules: new DataCollection(ValidationRuleData::class, []),
                                settings: new FormFieldSettingsData,
                                width: '50',
                                sortOrder: 0,
                                active: true,
                                options: new DataCollection(FormFieldOptionData::class, []),
                            ),
                            new FormFieldData(
                                id: 'field_last_id',
                                code: 'last_name',
                                type: 'text',
                                label: 'Last Name',
                                description: null,
                                placeholder: null,
                                validationRules: new DataCollection(ValidationRuleData::class, []),
                                settings: new FormFieldSettingsData,
                                width: '50',
                                sortOrder: 1,
                                active: true,
                                options: new DataCollection(FormFieldOptionData::class, []),
                            ),
                        ]),
                    ),
                ]),
            ),
        ]);

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.first_name', 'Jane')
            ->set('data.custom_fields.last_name', 'Smith')
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        $submission = $form->submissions()->latest()->first();

        expect($submission)->not->toBeNull()
            ->and($submission->data['custom_fields']['first_name'])->toBe('Jane')
            ->and($submission->data['custom_fields']['last_name'])->toBe('Smith');
    });

    it('rejects invalid image content in signature field', function (): void {
        Storage::fake('local');

        $form = Form::factory()->create([
            'name' => 'Signature Validation Form',
            'active' => true,
            'form_schema' => new FormSchemaData(
                sections: new DataCollection(FormSectionData::class, [
                    new FormSectionData(
                        name: 'Signature Section',
                        code: 'sig_section',
                        fields: new DataCollection(FormFieldData::class, [
                            new FormFieldData(
                                id: 'field_sig_id',
                                code: 'customer_signature',
                                type: 'signature',
                                label: 'Signature',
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

        $fakeImage = 'data:image/png;base64,'.base64_encode('not an image');

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.customer_signature', $fakeImage)
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        $submission = $form->submissions()->latest()->first();

        expect($submission)->not->toBeNull()
            ->and($submission->data['custom_fields']['customer_signature'])->toBe($fakeImage);
    });
});
