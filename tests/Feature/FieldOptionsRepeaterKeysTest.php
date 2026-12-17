<?php

declare(strict_types=1);

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Livewire\ManageFormSection;
use FilaForms\Core\Models\Form;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\LaravelData\DataCollection;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->form = Form::factory()->create([
        'form_schema' => FormSchemaData::from([
            'sections' => [
                FormSectionData::from([
                    'id' => 'section-1',
                    'code' => 'section-1',
                    'name' => 'Section',
                    'type' => 'section',
                    'sortOrder' => 0,
                    'active' => true,
                    'fields' => [
                        FormFieldData::from([
                            'id' => 'field-1',
                            'code' => 'role',
                            'type' => 'select',
                            'label' => 'Role',
                            'description' => null,
                            'placeholder' => null,
                            'validationRules' => new DataCollection(ValidationRuleData::class, []),
                            'settings' => new FormFieldSettingsData,
                            'width' => '100',
                            'sortOrder' => 0,
                            'active' => true,
                            'options' => new DataCollection(FormFieldOptionData::class, [
                                FormFieldOptionData::from(['value' => 'qa_engineer', 'label' => 'QA Engineer']),
                            ]),
                            'default' => null,
                        ]),
                    ],
                ]),
            ],
        ]),
    ]);

    $this->section = [
        'id' => 'section-1',
        'code' => 'section-1',
        'name' => 'Section',
    ];

});

function editSelectField(Form $form, array $section): Testable
{
    return Livewire::test(ManageFormSection::class, [
        'form' => $form,
        'section' => $section,
    ])
        ->set('activeFieldId', 'field-1')
        ->call('mountAction', 'editField');
}

function fieldOptions(Testable $component): array
{
    return $component->get('mountedActions')[0]['data']['options'] ?? [];
}

it('keys the auto-added blank option with a uuid string, never an integer', function (): void {
    $component = editSelectField($this->form, $this->section);

    $firstKey = array_key_first(fieldOptions($component));
    $component->set(sprintf('mountedActions.0.data.options.%s.value', $firstKey), 'qa_engineer');

    $keys = array_keys(fieldOptions($component));

    expect($keys)->toHaveCount(2)
        ->and($keys)->each->toBeString();
});

it('keeps every option row an array after the admin reorders the options', function (): void {
    $component = editSelectField($this->form, $this->section);

    $firstKey = array_key_first(fieldOptions($component));
    $component->set(sprintf('mountedActions.0.data.options.%s.value', $firstKey), 'qa_engineer');

    $keys = array_map('strval', array_keys(fieldOptions($component)));

    $component->call('mountAction', 'reorder', ['items' => array_reverse($keys)], [
        'schemaComponent' => 'mountedActionSchema0.options',
    ]);

    expect(fieldOptions($component))->each->toBeArray();
});

it('does not throw when typing in an option after a reorder', function (): void {
    $component = editSelectField($this->form, $this->section);

    $firstKey = array_key_first(fieldOptions($component));
    $component->set(sprintf('mountedActions.0.data.options.%s.value', $firstKey), 'qa_engineer');

    $keys = array_map('strval', array_keys(fieldOptions($component)));
    $blankKey = $keys[1];

    $component->call('mountAction', 'reorder', ['items' => array_reverse($keys)], [
        'schemaComponent' => 'mountedActionSchema0.options',
    ]);

    $component->set(sprintf('mountedActions.0.data.options.%s.value', $blankKey), 'developer');

    $values = collect(fieldOptions($component))
        ->map(fn (array $option): ?string => $option['value'] ?? null)
        ->values()
        ->all();

    expect($values)->toContain('qa_engineer')
        ->and($values)->toContain('developer');
});
