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
use FilaForms\Core\Services\Visibility\AlpineVisibilityGenerator;
use Spatie\LaravelData\DataCollection;

mutates(AlpineVisibilityGenerator::class);

function makeAlpineField(string $code, string $type = 'text', ?VisibilityData $visibility = null): FormFieldData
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

function makeAlpineVisibility(
    VisibilityMode $mode,
    VisibilityLogic $logic,
    array $conditions,
): VisibilityData {
    return VisibilityData::from([
        'mode' => $mode,
        'logic' => $logic,
        'conditions' => $conditions,
        'alwaysSave' => false,
    ]);
}

test('returns null for field without visibility conditions', function (): void {
    $generator = app(AlpineVisibilityGenerator::class);
    $field = makeAlpineField('name');
    $allFields = collect([$field]);

    expect($generator->buildVisibilityExpression($field, $allFields))->toBeNull();
});

test('returns null when allFields is null', function (): void {
    $generator = app(AlpineVisibilityGenerator::class);
    $field = makeAlpineField('name', 'text', makeAlpineVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [['field_code' => 'trigger', 'operator' => VisibilityOperator::EQUALS, 'value' => 'yes']],
    ));

    expect($generator->buildVisibilityExpression($field, null))->toBeNull();
});

test('generates expression using $get() accessor', function (): void {
    $generator = app(AlpineVisibilityGenerator::class);
    $trigger = makeAlpineField('trigger');
    $field = makeAlpineField('target', 'text', makeAlpineVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [['field_code' => 'trigger', 'operator' => VisibilityOperator::EQUALS, 'value' => 'yes']],
    ));

    $expression = $generator->buildVisibilityExpression($field, collect([$trigger, $field]));

    expect($expression)->toBeString()
        ->and($expression)->toContain("\$get('trigger')");
});

test('SHOW_WHEN generates direct condition', function (): void {
    $generator = app(AlpineVisibilityGenerator::class);
    $trigger = makeAlpineField('status');
    $field = makeAlpineField('details', 'text', makeAlpineVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [['field_code' => 'status', 'operator' => VisibilityOperator::EQUALS, 'value' => 'active']],
    ));

    $expression = $generator->buildVisibilityExpression($field, collect([$trigger, $field]));

    // SHOW_WHEN should NOT wrap in negation
    expect($expression)->not->toStartWith('!(');
});

test('HIDE_WHEN generates negated condition', function (): void {
    $generator = app(AlpineVisibilityGenerator::class);
    $trigger = makeAlpineField('status');
    $field = makeAlpineField('details', 'text', makeAlpineVisibility(
        VisibilityMode::HIDE_WHEN,
        VisibilityLogic::ALL,
        [['field_code' => 'status', 'operator' => VisibilityOperator::EQUALS, 'value' => 'hidden']],
    ));

    $expression = $generator->buildVisibilityExpression($field, collect([$trigger, $field]));

    // HIDE_WHEN wraps condition in negation
    expect($expression)->toContain('!');
});

test('ALL logic uses && operator between conditions', function (): void {
    $generator = app(AlpineVisibilityGenerator::class);
    $fieldA = makeAlpineField('a');
    $fieldB = makeAlpineField('b');
    $target = makeAlpineField('target', 'text', makeAlpineVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [
            ['field_code' => 'a', 'operator' => VisibilityOperator::EQUALS, 'value' => '1'],
            ['field_code' => 'b', 'operator' => VisibilityOperator::EQUALS, 'value' => '2'],
        ],
    ));

    $expression = $generator->buildVisibilityExpression($target, collect([$fieldA, $fieldB, $target]));

    expect($expression)->toContain('&&');
});

test('ANY logic uses || operator between conditions', function (): void {
    $generator = app(AlpineVisibilityGenerator::class);
    $fieldA = makeAlpineField('a');
    $fieldB = makeAlpineField('b');
    $target = makeAlpineField('target', 'text', makeAlpineVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ANY,
        [
            ['field_code' => 'a', 'operator' => VisibilityOperator::EQUALS, 'value' => '1'],
            ['field_code' => 'b', 'operator' => VisibilityOperator::EQUALS, 'value' => '2'],
        ],
    ));

    $expression = $generator->buildVisibilityExpression($target, collect([$fieldA, $fieldB, $target]));

    expect($expression)->toContain('||');
});

test('IS_EMPTY generates null/undefined/empty check', function (): void {
    $generator = app(AlpineVisibilityGenerator::class);
    $trigger = makeAlpineField('notes');
    $field = makeAlpineField('fallback', 'text', makeAlpineVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [['field_code' => 'notes', 'operator' => VisibilityOperator::IS_EMPTY, 'value' => null]],
    ));

    $expression = $generator->buildVisibilityExpression($field, collect([$trigger, $field]));

    expect($expression)->toContain('null')
        ->and($expression)->toContain('undefined');
});

test('GREATER_THAN generates parseFloat comparison', function (): void {
    $generator = app(AlpineVisibilityGenerator::class);
    $trigger = makeAlpineField('amount', 'number');
    $field = makeAlpineField('discount', 'text', makeAlpineVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [['field_code' => 'amount', 'operator' => VisibilityOperator::GREATER_THAN, 'value' => 100]],
    ));

    $expression = $generator->buildVisibilityExpression($field, collect([$trigger, $field]));

    expect($expression)->toContain('parseFloat')
        ->and($expression)->toContain('>');
});

test('field prefix is applied to $get accessor', function (): void {
    $generator = app(AlpineVisibilityGenerator::class);
    $trigger = makeAlpineField('status');
    $field = makeAlpineField('target', 'text', makeAlpineVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [['field_code' => 'status', 'operator' => VisibilityOperator::EQUALS, 'value' => 'ok']],
    ));

    $expression = $generator->buildVisibilityExpression($field, collect([$trigger, $field]), 'data');

    expect($expression)->toContain("\$get('data.status')");
});

test('exportVisibilityLogicToJs includes field metadata and dependencies', function (): void {
    $generator = app(AlpineVisibilityGenerator::class);
    $trigger = makeAlpineField('trigger');
    $dependent = makeAlpineField('dependent', 'text', makeAlpineVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [['field_code' => 'trigger', 'operator' => VisibilityOperator::EQUALS, 'value' => 'x']],
    ));

    $result = $generator->exportVisibilityLogicToJs(collect([$trigger, $dependent]));

    expect($result)->toHaveKeys(['fields', 'dependencies'])
        ->and($result['fields'])->toHaveKeys(['trigger', 'dependent'])
        ->and($result['dependencies'])->toHaveKey('trigger');
});

test('dangling SHOW_WHEN reference emits a literal false slot so the field stays hidden on the public form', function (): void {
    $generator = app(AlpineVisibilityGenerator::class);
    $dependent = makeAlpineField('dependent', 'text', makeAlpineVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ALL,
        [['field_code' => 'deleted_field', 'operator' => VisibilityOperator::EQUALS, 'value' => 'showme']],
    ));

    $expression = $generator->buildVisibilityExpression($dependent, collect([$dependent]));

    expect($expression)
        ->toBeString()
        ->and(trim($expression))->toBe('(false)');
});

test('dangling HIDE_WHEN reference also emits false (conservative — no leaks via dangling refs)', function (): void {
    $generator = app(AlpineVisibilityGenerator::class);
    $dependent = makeAlpineField('dependent', 'text', makeAlpineVisibility(
        VisibilityMode::HIDE_WHEN,
        VisibilityLogic::ALL,
        [['field_code' => 'deleted_field', 'operator' => VisibilityOperator::EQUALS, 'value' => 'showme']],
    ));

    $expression = $generator->buildVisibilityExpression($dependent, collect([$dependent]));

    expect(trim($expression))->toBe('(false)');
});

test('mixed dangling + valid SHOW_WHEN with OR logic still emits the valid condition path', function (): void {
    $generator = app(AlpineVisibilityGenerator::class);
    $trigger = makeAlpineField('trigger');
    $dependent = makeAlpineField('dependent', 'text', makeAlpineVisibility(
        VisibilityMode::SHOW_WHEN,
        VisibilityLogic::ANY,
        [
            ['field_code' => 'deleted_field', 'operator' => VisibilityOperator::EQUALS, 'value' => 'never'],
            ['field_code' => 'trigger', 'operator' => VisibilityOperator::EQUALS, 'value' => 'yes'],
        ],
    ));

    $expression = $generator->buildVisibilityExpression($dependent, collect([$trigger, $dependent]));

    expect($expression)
        ->toBeString()
        ->toContain('false')
        ->toContain('||')
        ->toContain("\$get('trigger')");
});
