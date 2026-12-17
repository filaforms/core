<?php

declare(strict_types=1);

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Visibility\VisibilityData;
use FilaForms\Core\Enums\VisibilityLogic;
use FilaForms\Core\Enums\VisibilityMode;
use FilaForms\Core\Enums\VisibilityOperator;
use FilaForms\Core\Services\Visibility\VisibilityEvaluator;
use Spatie\LaravelData\DataCollection;

mutates(VisibilityEvaluator::class);

function makeField(string $code, string $type = 'text', ?VisibilityData $visibility = null): FormFieldData
{
    return new FormFieldData(
        id: (string) str()->ulid(),
        code: $code,
        type: $type,
        label: ucfirst($code),
        description: null,
        placeholder: null,
        validationRules: new DataCollection(ValidationRuleData::class, []),
        settings: new FormFieldSettingsData,
        visibility: $visibility,
        width: '100',
        sortOrder: 0,
        active: true,
        options: new DataCollection(FormFieldOptionData::class, []),
    );
}

function makeVisibility(
    VisibilityMode $mode,
    VisibilityLogic $logic,
    array $conditions,
    bool $alwaysSave = false,
): VisibilityData {
    return VisibilityData::from([
        'mode' => $mode,
        'logic' => $logic,
        'conditions' => $conditions,
        'alwaysSave' => $alwaysSave,
    ]);
}

function makeCondition(string $fieldCode, VisibilityOperator $operator, mixed $value = null): array
{
    return [
        'field_code' => $fieldCode,
        'operator' => $operator,
        'value' => $value,
    ];
}

test('field without visibility is always visible', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('name');

    expect($evaluator->evaluateVisibility($field, []))->toBeTrue();
});

test('field with ALWAYS_VISIBLE mode is always visible', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('name', 'text', makeVisibility(
        VisibilityMode::ALWAYS_VISIBLE,
        VisibilityLogic::ALL,
        [],
    ));

    expect($evaluator->evaluateVisibility($field, ['other' => 'any']))->toBeTrue();
});

test('SHOW_WHEN with equals condition shows field when condition met', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('details', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [makeCondition('type', VisibilityOperator::EQUALS, 'business')],
    ));

    expect($evaluator->evaluateVisibility($field, ['type' => 'business']))->toBeTrue()
        ->and($evaluator->evaluateVisibility($field, ['type' => 'personal']))->toBeFalse();
});

test('HIDE_WHEN with equals condition hides field when condition met', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('details', 'text', makeVisibility(
        VisibilityMode::HIDE_WHEN,
        VisibilityLogic::ALL,
        [makeCondition('type', VisibilityOperator::EQUALS, 'none')],
    ));

    expect($evaluator->evaluateVisibility($field, ['type' => 'none']))->toBeFalse()
        ->and($evaluator->evaluateVisibility($field, ['type' => 'some']))->toBeTrue();
});

test('ALL logic requires every condition to match', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('summary', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [
            makeCondition('country', VisibilityOperator::EQUALS, 'US'),
            makeCondition('age', VisibilityOperator::GREATER_THAN, 18),
        ],
    ));

    expect($evaluator->evaluateVisibility($field, ['country' => 'US', 'age' => 25]))->toBeTrue()
        ->and($evaluator->evaluateVisibility($field, ['country' => 'US', 'age' => 15]))->toBeFalse()
        ->and($evaluator->evaluateVisibility($field, ['country' => 'CA', 'age' => 25]))->toBeFalse();
});

test('ANY logic requires at least one condition to match', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('contact', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ANY,
        [
            makeCondition('type', VisibilityOperator::EQUALS, 'business'),
            makeCondition('type', VisibilityOperator::EQUALS, 'enterprise'),
        ],
    ));

    expect($evaluator->evaluateVisibility($field, ['type' => 'business']))->toBeTrue()
        ->and($evaluator->evaluateVisibility($field, ['type' => 'enterprise']))->toBeTrue()
        ->and($evaluator->evaluateVisibility($field, ['type' => 'personal']))->toBeFalse();
});

test('NOT_EQUALS operator', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('f', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [makeCondition('status', VisibilityOperator::NOT_EQUALS, 'closed')],
    ));

    expect($evaluator->evaluateVisibility($field, ['status' => 'open']))->toBeTrue()
        ->and($evaluator->evaluateVisibility($field, ['status' => 'closed']))->toBeFalse();
});

test('CONTAINS operator with string values', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('f', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [makeCondition('email', VisibilityOperator::CONTAINS, 'gmail')],
    ));

    expect($evaluator->evaluateVisibility($field, ['email' => 'user@gmail.com']))->toBeTrue()
        ->and($evaluator->evaluateVisibility($field, ['email' => 'user@yahoo.com']))->toBeFalse();
});

test('NOT_CONTAINS operator', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('f', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [makeCondition('note', VisibilityOperator::NOT_CONTAINS, 'spam')],
    ));

    expect($evaluator->evaluateVisibility($field, ['note' => 'hello world']))->toBeTrue()
        ->and($evaluator->evaluateVisibility($field, ['note' => 'this is spam']))->toBeFalse();
});

test('GREATER_THAN operator', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('f', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [makeCondition('amount', VisibilityOperator::GREATER_THAN, 100)],
    ));

    expect($evaluator->evaluateVisibility($field, ['amount' => 150]))->toBeTrue()
        ->and($evaluator->evaluateVisibility($field, ['amount' => 50]))->toBeFalse()
        ->and($evaluator->evaluateVisibility($field, ['amount' => 100]))->toBeFalse();
});

test('LESS_THAN operator', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('f', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [makeCondition('quantity', VisibilityOperator::LESS_THAN, 10)],
    ));

    expect($evaluator->evaluateVisibility($field, ['quantity' => 5]))->toBeTrue()
        ->and($evaluator->evaluateVisibility($field, ['quantity' => 15]))->toBeFalse()
        ->and($evaluator->evaluateVisibility($field, ['quantity' => 10]))->toBeFalse();
});

test('IS_EMPTY operator', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('f', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [makeCondition('notes', VisibilityOperator::IS_EMPTY)],
    ));

    expect($evaluator->evaluateVisibility($field, ['notes' => null]))->toBeTrue()
        ->and($evaluator->evaluateVisibility($field, ['notes' => '']))->toBeTrue()
        ->and($evaluator->evaluateVisibility($field, ['notes' => '  ']))->toBeTrue()
        ->and($evaluator->evaluateVisibility($field, ['notes' => 'content']))->toBeFalse();
});

test('IS_NOT_EMPTY operator', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('f', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [makeCondition('name', VisibilityOperator::IS_NOT_EMPTY)],
    ));

    expect($evaluator->evaluateVisibility($field, ['name' => 'John']))->toBeTrue()
        ->and($evaluator->evaluateVisibility($field, ['name' => null]))->toBeFalse()
        ->and($evaluator->evaluateVisibility($field, ['name' => '']))->toBeFalse();
});

test('missing field value in fieldValues defaults to null', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('f', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [makeCondition('missing_field', VisibilityOperator::IS_EMPTY)],
    ));

    expect($evaluator->evaluateVisibility($field, []))->toBeTrue();
});

test('cascading visibility hides child when parent is hidden', function (): void {
    $evaluator = app(VisibilityEvaluator::class);

    $parentField = makeField('parent', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [makeCondition('trigger', VisibilityOperator::EQUALS, 'yes')],
    ));

    $childField = makeField('child', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [makeCondition('parent', VisibilityOperator::IS_NOT_EMPTY)],
    ));

    $allFields = collect([$parentField, $childField]);

    expect($evaluator->evaluateVisibilityWithCascading($childField, ['trigger' => 'no', 'parent' => 'value'], $allFields))->toBeFalse();

    expect($evaluator->evaluateVisibilityWithCascading($childField, ['trigger' => 'yes', 'parent' => 'value'], $allFields))->toBeTrue();
});

test('hasVisibilityConditions returns false for field without conditions', function (): void {
    $evaluator = app(VisibilityEvaluator::class);

    expect($evaluator->hasVisibilityConditions(makeField('plain')))->toBeFalse();
});

test('getDependentFields returns field codes from conditions', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('f', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [
            makeCondition('field_a', VisibilityOperator::EQUALS, 'x'),
            makeCondition('field_b', VisibilityOperator::IS_NOT_EMPTY),
        ],
    ));

    expect($evaluator->getDependentFields($field))->toBe(['field_a', 'field_b']);
});

test('calculateDependencies builds reverse dependency map', function (): void {
    $evaluator = app(VisibilityEvaluator::class);

    $trigger = makeField('trigger');
    $dependent = makeField('dependent', 'text', makeVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [makeCondition('trigger', VisibilityOperator::EQUALS, 'yes')],
    ));

    $deps = $evaluator->calculateDependencies(collect([$trigger, $dependent]));

    expect($deps)->toHaveKey('trigger')
        ->and($deps['trigger'])->toContain('dependent');
});

test('shouldAlwaysSave returns true when alwaysSave is set', function (): void {
    $evaluator = app(VisibilityEvaluator::class);
    $field = makeField('hidden_but_saved', 'text', makeVisibility(
        VisibilityMode::HIDE_WHEN,
        VisibilityLogic::ALL,
        [makeCondition('x', VisibilityOperator::EQUALS, 'y')],
        alwaysSave: true,
    ));

    expect($evaluator->shouldAlwaysSave($field))->toBeTrue();
});
