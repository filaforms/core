<?php

declare(strict_types=1);

use FilaForms\Core\Support\FormTemplates;

mutates(FormTemplates::class);

it('converts a template to FormSchemaData-compatible array', function (): void {
    $result = FormTemplates::toFormSchemaArray('contact-form');

    expect($result)
        ->toBeArray()
        ->toHaveKey('schema')
        ->and($result['schema'])
        ->toHaveKey('sections')
        ->and($result['schema']['sections'])
        ->toBeArray()
        ->not->toBeEmpty()
        ->and($result['schema']['sections'][0])
        ->toHaveKeys(['name', 'code', 'active', 'fields'])
        ->and($result['schema']['sections'][0]['fields'][0])
        ->toHaveKeys(['label', 'type', 'code', 'active', 'width']);
});

it('returns empty array for unknown template key', function (): void {
    $result = FormTemplates::toFormSchemaArray('nonexistent-template');

    expect($result)->toBe([]);
});
