<?php

declare(strict_types=1);

use FilaForms\Core\Components\Forms\CheckboxComponent;
use FilaForms\Core\Components\Forms\ToggleComponent;

test('CheckboxComponent: ["1"] sets default to true', function (): void {
    $field = makeFieldData('checkbox', ['1']);
    expect((new CheckboxComponent)->create($field)->getDefaultState())->toBeTrue();
});

test('CheckboxComponent: ["0"] sets default to false', function (): void {
    $field = makeFieldData('checkbox', ['0']);
    expect((new CheckboxComponent)->create($field)->getDefaultState())->toBeFalse();
});

test('CheckboxComponent: null default leaves Filament baseline (false)', function (): void {
    $field = makeFieldData('checkbox');
    expect((new CheckboxComponent)->create($field)->getDefaultState())->toBeFalse();
});

test('ToggleComponent: ["1"] sets default to true', function (): void {
    $field = makeFieldData('toggle', ['1']);
    expect((new ToggleComponent)->create($field)->getDefaultState())->toBeTrue();
});

test('ToggleComponent: ["0"] sets default to false', function (): void {
    $field = makeFieldData('toggle', ['0']);
    expect((new ToggleComponent)->create($field)->getDefaultState())->toBeFalse();
});

test('ToggleComponent: null default leaves Filament baseline (false)', function (): void {
    $field = makeFieldData('toggle');
    expect((new ToggleComponent)->create($field)->getDefaultState())->toBeFalse();
});
