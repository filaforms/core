<?php

declare(strict_types=1);

use FilaForms\Core\Components\Forms\CheckboxListComponent;
use FilaForms\Core\Components\Forms\MultiSelectComponent;
use FilaForms\Core\Components\Forms\TagsInputComponent;

dataset('array_components', [
    'multi-select' => [MultiSelectComponent::class, 'multi-select', ['qa', 'dev'], ['qa', 'dev', 'ops']],
    'checkbox-list' => [CheckboxListComponent::class, 'checkbox-list', ['qa', 'dev'], ['qa', 'dev', 'ops']],
    'tags-input' => [TagsInputComponent::class, 'tags-input', ['php', 'laravel'], []],
]);

test('array component applies array default verbatim', function (string $componentClass, string $type, array $default, array $options): void {
    $field = makeFieldData($type, $default, $options);
    $component = (new $componentClass)->create($field);
    expect($component->getDefaultState())->toBe($default);
})->with('array_components');

test('array component leaves default null when no default set', function (string $componentClass, string $type, array $default, array $options): void {
    $field = makeFieldData($type, null, $options);
    $component = (new $componentClass)->create($field);
    // TagsInput has a hardcoded ->default([]) baseline. All others should be null.
    if ($componentClass === TagsInputComponent::class) {
        expect($component->getDefaultState())->toBe([]);
    } else {
        expect($component->getDefaultState())->toBeNull();
    }
})->with('array_components');

test('array component passes [] default through to Filament unchanged', function (string $componentClass, string $type, array $default, array $options): void {
    $field = makeFieldData($type, [], $options);
    $component = (new $componentClass)->create($field);

    // Spec Decision 3: [] is normalized to null at the WRITE boundary
    // (validator early-returns, manual editor collapses, AI prompt instructs null).
    // Component code does NOT normalize — it passes the array verbatim.
    // Filament renders [] and null identically for these components, so the
    // contract is preserved end-to-end even though component output is [].
    expect($component->getDefaultState())->toBe([]);
})->with('array_components');
