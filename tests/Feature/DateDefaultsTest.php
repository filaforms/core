<?php

declare(strict_types=1);

use FilaForms\Core\Components\Forms\DateComponent;
use FilaForms\Core\Components\Forms\DateTimeComponent;

test('DateComponent: ISO date default is applied', function (): void {
    $field = makeFieldData('date', ['2026-05-02']);
    expect((new DateComponent)->create($field)->getDefaultState())->toBe('2026-05-02');
});

test('DateTimeComponent: ISO datetime default is applied', function (): void {
    $field = makeFieldData('date-time', ['2026-05-02 14:30:00']);
    expect((new DateTimeComponent)->create($field)->getDefaultState())->toBe('2026-05-02 14:30:00');
});

test('DateComponent: null default leaves it null', function (): void {
    $field = makeFieldData('date');
    expect((new DateComponent)->create($field)->getDefaultState())->toBeNull();
});
