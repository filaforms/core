<?php

declare(strict_types=1);

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Data\Visibility\VisibilityData;
use FilaForms\Core\Enums\VisibilityLogic;
use FilaForms\Core\Enums\VisibilityMode;
use FilaForms\Core\Enums\VisibilityOperator;
use FilaForms\Core\Livewire\ManageFormSection;
use FilaForms\Core\Models\Form;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\LaravelData\DataCollection;

uses(RefreshDatabase::class);

function makeFieldForDeleteTest(string $id, string $label, ?VisibilityData $visibility = null, ?string $code = null): FormFieldData
{
    return FormFieldData::from([
        'id' => $id,
        'code' => $code ?? $id,
        'type' => 'text',
        'label' => $label,
        'description' => null,
        'placeholder' => null,
        'validationRules' => new DataCollection(ValidationRuleData::class, []),
        'settings' => new FormFieldSettingsData,
        'visibility' => $visibility,
        'width' => '100',
        'sortOrder' => 0,
        'active' => true,
        'options' => new DataCollection(FormFieldOptionData::class, []),
    ]);
}

function makeFormWithFieldRefs(): Form
{
    $fieldB = makeFieldForDeleteTest('field-b', 'Field B', VisibilityData::from([
        'mode' => VisibilityMode::SHOW_WHEN,
        'logic' => VisibilityLogic::ALL,
        'conditions' => [
            ['field_code' => 'field-a', 'operator' => VisibilityOperator::EQUALS, 'value' => 'showme'],
        ],
        'alwaysSave' => false,
    ]));

    /** @var Form $form */
    $form = Form::factory()->create([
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
                        makeFieldForDeleteTest('field-a', 'Field A'),
                        $fieldB,
                    ],
                ]),
            ],
        ]),
    ]);

    return $form;
}

it('detects dependent fields when the field queued for deletion is referenced by a visibility condition', function (): void {
    $form = makeFormWithFieldRefs();

    $component = Livewire::test(ManageFormSection::class, [
        'form' => $form,
        'section' => [
            'id' => 'section-1',
            'code' => 'section-1',
            'name' => 'Section',
        ],
    ])
        ->set('activeFieldId', 'field-a');

    expect($component->instance()->findFieldsReferencingActive())->toBe(['Field B']);
});

it('detects dependents even when the field id and code diverge (imported templates often have different ids and codes)', function (): void {
    // Field A: id = "field-a-id", code = "trigger". A condition row referencing
    // "trigger" must still surface Field B as a dependent when we delete by id.
    $fieldA = makeFieldForDeleteTest('field-a-id', 'Field A', code: 'trigger');

    $fieldB = makeFieldForDeleteTest('field-b-id', 'Field B', VisibilityData::from([
        'mode' => VisibilityMode::SHOW_WHEN,
        'logic' => VisibilityLogic::ALL,
        'conditions' => [
            ['field_code' => 'trigger', 'operator' => VisibilityOperator::EQUALS, 'value' => 'go'],
        ],
        'alwaysSave' => false,
    ]), code: 'field-b-code');

    /** @var Form $form */
    $form = Form::factory()->create([
        'form_schema' => FormSchemaData::from([
            'sections' => [
                FormSectionData::from([
                    'id' => 'section-1',
                    'code' => 'section-1',
                    'name' => 'Section',
                    'type' => 'section',
                    'sortOrder' => 0,
                    'active' => true,
                    'fields' => [$fieldA, $fieldB],
                ]),
            ],
        ]),
    ]);

    $component = Livewire::test(ManageFormSection::class, [
        'form' => $form,
        'section' => [
            'id' => 'section-1',
            'code' => 'section-1',
            'name' => 'Section',
        ],
    ])
        ->set('activeFieldId', 'field-a-id');

    expect($component->instance()->findFieldsReferencingActive())->toBe(['Field B']);
});

it('returns no dependents when the field queued for deletion is not referenced anywhere', function (): void {
    $form = makeFormWithFieldRefs();

    $component = Livewire::test(ManageFormSection::class, [
        'form' => $form,
        'section' => [
            'id' => 'section-1',
            'code' => 'section-1',
            'name' => 'Section',
        ],
    ])
        ->set('activeFieldId', 'field-b');

    expect($component->instance()->findFieldsReferencingActive())->toBe([]);
});
