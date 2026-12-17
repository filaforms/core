<?php

declare(strict_types=1);

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Services\ComponentFactory;
use Filament\Tables\Filters\SelectFilter;

it('builds a select filter for a single-choice field', function (): void {
    $field = makeFieldData('select', options: ['starter', 'enterprise']);

    $filter = app(ComponentFactory::class)->createTableFilter($field);

    expect($filter)->toBeInstanceOf(SelectFilter::class)
        ->and($filter->getName())->toBe('ff_test')
        ->and($filter->getOptions())->toBe(['starter' => 'Starter', 'enterprise' => 'Enterprise']);
});

it('builds a select filter for every filterable field type', function (string $type): void {
    $field = makeFieldData($type, options: ['one', 'two']);

    expect(app(ComponentFactory::class)->createTableFilter($field))->toBeInstanceOf(SelectFilter::class);
})->with(['select', 'radio', 'toggle-buttons', 'multi-select', 'checkbox-list']);

it('builds no filter for field types that are not filterable', function (string $type): void {
    $field = makeFieldData($type);

    expect(app(ComponentFactory::class)->createTableFilter($field))->toBeNull();
})->with(['text', 'textarea', 'email', 'number', 'date', 'file-upload', 'signature']);

it('builds no filter for an unknown field type', function (): void {
    $field = makeFieldData('not-a-real-type');

    expect(app(ComponentFactory::class)->createTableFilter($field))->toBeNull();
});

it('builds no filter for a field code that could escape the JSON path', function (string $code): void {
    $field = makeFieldData('select', options: ['one']);
    $field = new FormFieldData(
        id: $field->id,
        code: $code,
        type: $field->type,
        label: $field->label,
        description: null,
        placeholder: null,
        validationRules: $field->validationRules,
        settings: $field->settings,
        options: $field->options,
    );

    expect(app(ComponentFactory::class)->createTableFilter($field))->toBeNull();
})->with(['plan->nested', 'plan.dot', 'plan value', 'plan"quote', 'plan;drop', 'план']);
