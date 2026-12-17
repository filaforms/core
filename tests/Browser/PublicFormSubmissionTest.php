<?php

declare(strict_types=1);

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Models\Form;
use Spatie\LaravelData\DataCollection;

function createPublicFormWithFields(): Form
{
    return Form::factory()->create([
        'name' => 'Contact Form',
        'active' => true,
        'starts_at' => null,
        'ends_at' => null,
        'form_schema' => new FormSchemaData(
            sections: new DataCollection(FormSectionData::class, [
                new FormSectionData(
                    name: 'Contact Info',
                    code: 'contact_info',
                    fields: new DataCollection(FormFieldData::class, [
                        new FormFieldData(
                            id: 'field_name_id',
                            code: 'full_name',
                            type: 'text',
                            label: 'Full Name',
                            description: null,
                            placeholder: 'Enter your full name',
                            validationRules: new DataCollection(ValidationRuleData::class, [
                                new ValidationRuleData(name: 'required'),
                            ]),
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
                            label: 'Email Address',
                            description: null,
                            placeholder: 'you@example.com',
                            validationRules: new DataCollection(ValidationRuleData::class, [
                                new ValidationRuleData(name: 'required'),
                            ]),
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

test('public form page loads and displays fields', function (): void {
    $form = createPublicFormWithFields();

    $this->visit('/filaforms/'.$form->id)
        ->assertSee('Contact Form')
        ->assertSee('Full Name')
        ->assertSee('Email Address')
        ->assertSee('Submit');
});

test('form submission with valid data shows success', function (): void {
    $form = createPublicFormWithFields();

    $this->visit('/filaforms/'.$form->id)
        ->type('[id="form.custom_fields.full_name"]', 'Jane Doe')
        ->type('[id="form.custom_fields.email_address"]', 'jane@example.com')
        ->press('Submit')
        ->assertSee('Your response has been received and saved.');
});

test('form submission with empty required fields shows validation errors', function (): void {
    $form = createPublicFormWithFields();

    $page = $this->visit('/filaforms/'.$form->id);

    // Verify fields have the required attribute
    expect($page->attribute('[id="form.custom_fields.full_name"]', 'required'))->not->toBeNull();
    expect($page->attribute('[id="form.custom_fields.email_address"]', 'required'))->not->toBeNull();

    // Bypass native HTML5 validation to trigger server-side Livewire validation
    $page->script("document.querySelectorAll('[required]').forEach(el => el.removeAttribute('required'))");

    $page->press('Submit')
        ->assertSee('field is required');
});
