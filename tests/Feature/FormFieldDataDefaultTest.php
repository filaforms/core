<?php

declare(strict_types=1);

use FilaForms\Core\Data\Fields\FormFieldData;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Validation\ValidationException;

test('FormFieldData hydrates with default = null when key absent (backward compat)', function (): void {
    $data = FormFieldData::from(makeFieldArray());
    expect($data->default)->toBeNull();
});

test('FormFieldData hydrates with default array when present', function (): void {
    $data = FormFieldData::from(makeFieldArray(['default' => ['qa_engineer']]));
    expect($data->default)->toBe(['qa_engineer']);
});

test('FormFieldData accepts multi-value default for multi-select', function (): void {
    $data = FormFieldData::from(makeFieldArray([
        'type' => 'multi-select',
        'default' => ['qa', 'frontend'],
        'options' => [
            ['value' => 'qa', 'label' => 'QA', 'sortOrder' => 0],
            ['value' => 'frontend', 'label' => 'Frontend', 'sortOrder' => 1],
        ],
    ]));
    expect($data->default)->toBe(['qa', 'frontend']);
});

test('default values for select must reference an existing option value', function (): void {
    expect(fn (): Arrayable|array => FormFieldData::validate(makeFieldArray([
        'type' => 'select',
        'default' => ['nonexistent'],
        'options' => [
            ['value' => 'qa', 'label' => 'QA', 'sortOrder' => 0],
        ],
    ])))->toThrow(ValidationException::class);
});

test('default values for number must be numeric', function (): void {
    expect(fn (): Arrayable|array => FormFieldData::validate(makeFieldArray([
        'type' => 'number',
        'default' => ['not-a-number'],
    ])))->toThrow(ValidationException::class);
});

test('default values for checkbox must be 0 or 1', function (): void {
    expect(fn (): Arrayable|array => FormFieldData::validate(makeFieldArray([
        'type' => 'checkbox',
        'default' => ['maybe'],
    ])))->toThrow(ValidationException::class);

    // valid case
    expect(FormFieldData::validate(makeFieldArray([
        'type' => 'checkbox',
        'default' => ['1'],
    ])))->toBeArray();
});

test('default values for date reject relative strings like "yesterday"', function (): void {
    expect(fn (): Arrayable|array => FormFieldData::validate(makeFieldArray([
        'type' => 'date',
        'default' => ['yesterday'],
    ])))->toThrow(ValidationException::class);
});

test('default values for date accept ISO YYYY-MM-DD', function (): void {
    expect(FormFieldData::validate(makeFieldArray([
        'type' => 'date',
        'default' => ['2026-05-02'],
    ])))->toBeArray();
});

test('default values for date-time must be parseable in ISO Y-m-d H:i:s format', function (): void {
    expect(fn (): Arrayable|array => FormFieldData::validate(makeFieldArray([
        'type' => 'date-time',
        'default' => ['not a datetime'],
    ])))->toThrow(ValidationException::class);

    expect(FormFieldData::validate(makeFieldArray([
        'type' => 'date-time',
        'default' => ['2026-05-02 14:30:00'],
    ])))->toBeArray();
});
