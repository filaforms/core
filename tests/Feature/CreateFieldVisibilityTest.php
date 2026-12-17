<?php

declare(strict_types=1);

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Enums\VisibilityLogic;
use FilaForms\Core\Enums\VisibilityMode;
use FilaForms\Core\Enums\VisibilityOperator;
use FilaForms\Core\Filament\Schemas\Components\VisibilityConditionsComponent;
use FilaForms\Core\Livewire\ManageFormSection;
use FilaForms\Core\Models\Form;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
                            'id' => 'trigger',
                            'code' => 'trigger',
                            'type' => 'text',
                            'label' => 'Trigger',
                            'description' => null,
                            'placeholder' => null,
                            'validationRules' => new DataCollection(ValidationRuleData::class, []),
                            'settings' => new FormFieldSettingsData,
                            'width' => '100',
                            'sortOrder' => 0,
                            'active' => true,
                            'options' => new DataCollection(FormFieldOptionData::class, []),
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

it('persists the typed-in text value for visibility conditions on the *create* path', function (): void {
    // Mimic the real browser flow: user picks the mode, fills in `text_value` (the
    // visible TextInput for non-choice fields) but never touches the canonical
    // `value` Hidden directly. Inputs that are not `live()` don't fire their
    // `afterStateUpdated` until something else triggers a server roundtrip — so a
    // user who types and clicks Submit immediately loses the value.
    Livewire::test(ManageFormSection::class, [
        'form' => $this->form,
        'section' => $this->section,
    ])
        ->call('mountAction', 'createField')
        ->set('mountedActions.0.data.label', 'Dependent')
        ->set('mountedActions.0.data.type', 'text')
        ->set('mountedActions.0.data.visibility_ui.mode', VisibilityMode::SHOW_WHEN->value)
        ->set('mountedActions.0.data.visibility_ui.logic', VisibilityLogic::ALL->value)
        ->set('mountedActions.0.data.visibility_ui.conditions', [[
            'field_code' => 'trigger',
            'operator' => VisibilityOperator::EQUALS->value,
            'text_value' => 'showme',
            // intentionally NOT setting `value` — that's what the bug is about
        ]])
        ->call('callMountedAction')
        ->assertHasNoErrors();

    $refreshed = $this->form->fresh();

    $fields = $refreshed->getFormSchema()->sections->first()->fields;
    $dependent = $fields->toCollection()->firstWhere('label', 'Dependent');

    expect($dependent)->not->toBeNull();
    expect($dependent->visibility)->not->toBeNull('visibility array MUST be persisted on the very first create save');
    expect($dependent->visibility->mode)->toBe(VisibilityMode::SHOW_WHEN);
    expect($dependent->visibility->conditions)->not->toBeNull();
    expect($dependent->visibility->conditions->count())->toBe(1);

    $condition = $dependent->visibility->conditions->toCollection()->first();
    expect($condition->field_code)->toBe('trigger');
    expect($condition->operator)->toBe(VisibilityOperator::EQUALS);
    expect($condition->value)->toBe('showme');
});

it('seeds a fully-keyed empty condition row so the visible value inputs can entangle reliably (unit-tests the helper used by every code path that creates a fresh row)', function (): void {
    // The browser bug we shipped twice: when a new condition row only carries
    // field_code + operator (the previous default), Filament's Select / Toggle /
    // TextInput cannot $wire.entangle to keys that don't exist server-side, so
    // the user's "Designer" choice lived in Alpine state but never reached
    // Livewire — the row saved with value=null and validation reported "Value
    // is required" even though the UI showed Designer selected. The fix is to
    // seed every value-bearing key from row creation. This test pins that
    // contract directly via reflection so future refactors can't regress it
    // without flagging.
    $row = VisibilityConditionsComponent::blankConditionRow();

    foreach (['field_code', 'operator', 'value', 'single_value', 'multiple_values', 'boolean_value', 'text_value'] as $key) {
        expect(array_key_exists($key, $row))->toBeTrue(sprintf(
            'blank row must seed key "%s" so the matching virtual input can entangle reliably',
            $key,
        ));
    }
});

it('blocks save when the operator requires a comparison value but the value is left blank', function (): void {
    $component = Livewire::test(ManageFormSection::class, [
        'form' => $this->form,
        'section' => $this->section,
    ])
        ->call('mountAction', 'createField')
        ->set('mountedActions.0.data.label', 'Dependent')
        ->set('mountedActions.0.data.type', 'text')
        ->set('mountedActions.0.data.visibility_ui.mode', VisibilityMode::SHOW_WHEN->value)
        ->set('mountedActions.0.data.visibility_ui.logic', VisibilityLogic::ALL->value)
        ->set('mountedActions.0.data.visibility_ui.conditions', [[
            'field_code' => 'trigger',
            'operator' => VisibilityOperator::EQUALS->value,
            // text_value and value left blank intentionally
        ]])
        ->call('callMountedAction');

    // Filament's assertHasFormErrors can't be used here — Livewire/Filament
    // resolves the `form` property to the Form model rather than a schema
    // named "form". Instead, assert directly on the Livewire validation bag
    // that the type-specific virtual value input emitted a "required" error,
    // so a future regression where the field saves with value=null and no
    // validation fires would still fail.
    $component->assertHasErrors('mountedActions.0.data.visibility_ui.conditions.0.text_value');

    $fields = $this->form->fresh()->getFormSchema()->sections->first()->fields;

    expect($fields->toCollection()->firstWhere('label', 'Dependent'))->toBeNull(
        'A condition with a blank value must block the create action, leaving no Dependent field persisted',
    );
});

it('allows save when the operator is IS_EMPTY / IS_NOT_EMPTY (no value needed)', function (): void {
    Livewire::test(ManageFormSection::class, [
        'form' => $this->form,
        'section' => $this->section,
    ])
        ->call('mountAction', 'createField')
        ->set('mountedActions.0.data.label', 'OnlyWhenEmpty')
        ->set('mountedActions.0.data.type', 'text')
        ->set('mountedActions.0.data.visibility_ui.mode', VisibilityMode::SHOW_WHEN->value)
        ->set('mountedActions.0.data.visibility_ui.logic', VisibilityLogic::ALL->value)
        ->set('mountedActions.0.data.visibility_ui.conditions', [[
            'field_code' => 'trigger',
            'operator' => VisibilityOperator::IS_EMPTY->value,
        ]])
        ->call('callMountedAction')
        ->assertHasNoErrors();

    $dependent = $this->form->fresh()->getFormSchema()->sections->first()->fields
        ->toCollection()
        ->firstWhere('label', 'OnlyWhenEmpty');

    expect($dependent)->not->toBeNull();
    expect($dependent->visibility?->conditions?->toCollection()->first()->operator)
        ->toBe(VisibilityOperator::IS_EMPTY);
});

it('still persists visibility conditions on subsequent edit-field saves (regression guard)', function (): void {
    // Create plain field first.
    Livewire::test(ManageFormSection::class, [
        'form' => $this->form,
        'section' => $this->section,
    ])
        ->call('mountAction', 'createField')
        ->set('mountedActions.0.data.label', 'Dependent')
        ->set('mountedActions.0.data.type', 'text')
        ->call('callMountedAction')
        ->assertHasNoErrors();

    $created = $this->form->fresh()->getFormSchema()->sections->first()->fields
        ->toCollection()
        ->firstWhere('label', 'Dependent');

    expect($created)->not->toBeNull();

    // Now configure visibility via the edit modal — this path already works.
    Livewire::test(ManageFormSection::class, [
        'form' => $this->form->fresh(),
        'section' => $this->section,
    ])
        ->set('activeFieldId', $created->id)
        ->call('mountAction', 'editField')
        ->set('mountedActions.0.data.visibility_ui.mode', VisibilityMode::SHOW_WHEN->value)
        ->set('mountedActions.0.data.visibility_ui.logic', VisibilityLogic::ALL->value)
        ->set('mountedActions.0.data.visibility_ui.conditions', [[
            'field_code' => 'trigger',
            'operator' => VisibilityOperator::EQUALS->value,
            'value' => 'showme',
            'text_value' => 'showme',
        ]])
        ->call('callMountedAction')
        ->assertHasNoErrors();

    $dependent = $this->form->fresh()->getFormSchema()->sections->first()->fields
        ->toCollection()
        ->firstWhere('label', 'Dependent');

    expect($dependent->visibility)->not->toBeNull();
    expect($dependent->visibility->mode)->toBe(VisibilityMode::SHOW_WHEN);
});
