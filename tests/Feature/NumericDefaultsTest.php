<?php

declare(strict_types=1);

use FilaForms\Core\Components\Forms\NumberComponent;

test('NumberComponent: integer string default coerces to int', function (): void {
    $field = makeFieldData('number', ['42']);
    expect((new NumberComponent)->create($field)->getDefaultState())->toBe(42);
});

test('NumberComponent: decimal string default coerces to float', function (): void {
    $field = makeFieldData('number', ['3.14']);
    expect((new NumberComponent)->create($field)->getDefaultState())->toBe(3.14);
});

test('NumberComponent: null default leaves it null', function (): void {
    $field = makeFieldData('number');
    expect((new NumberComponent)->create($field)->getDefaultState())->toBeNull();
});
