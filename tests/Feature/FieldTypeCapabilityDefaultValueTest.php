<?php

declare(strict_types=1);

use FilaForms\Core\Enums\FieldTypeCapability;
use FilaForms\Core\Services\FieldTypeManager;

test('DEFAULT_VALUE capability exists on enum', function (): void {
    expect(FieldTypeCapability::tryFrom('default_value'))
        ->toBe(FieldTypeCapability::DEFAULT_VALUE);
});

test('text-like field types support default_value capability', function (string $key): void {
    $manager = app(FieldTypeManager::class);
    expect($manager->supportsCapability($key, 'default_value'))->toBeTrue();
})->with(['text', 'email', 'select', 'multi-select', 'radio', 'checkbox', 'number', 'date']);

test('excluded field types do not support default_value capability', function (string $key): void {
    $manager = app(FieldTypeManager::class);
    expect($manager->supportsCapability($key, 'default_value'))->toBeFalse();
})->with(['signature', 'file-upload', 'section-divider', 'line-items', 'link']);
