<?php

declare(strict_types=1);

use FilaForms\Core\Models\FormSubmission;
use FilaForms\Core\Tables\Columns\ExpandableTextColumn;

mutates(ExpandableTextColumn::class);

beforeEach(function (): void {
    $this->submission = FormSubmission::factory()->create();
});

function makeColumn(mixed $state, ?string $dataPath = null): ExpandableTextColumn
{
    $submission = test()->submission;

    $column = Mockery::mock(ExpandableTextColumn::class)
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    $column->name('test_field');
    $column->shouldReceive('getState')->andReturn($state);
    $column->shouldReceive('getRecord')->andReturn($submission);

    if ($dataPath !== null) {
        $column->dataPath($dataPath);
    }

    return $column;
}

it('returns empty span for null state', function (): void {
    expect(makeColumn(null)->toEmbeddedHtml())->toBe('<span></span>');
});

it('renders boolean true as Yes without truncation attributes', function (): void {
    $html = makeColumn(true)->toEmbeddedHtml();

    expect($html)
        ->toContain('Yes')
        ->not->toContain('data-record-id');
});

it('renders boolean false as No', function (): void {
    expect(makeColumn(false)->toEmbeddedHtml())->toContain('No');
});

it('returns empty span for empty string', function (): void {
    expect(makeColumn('')->toEmbeddedHtml())->toBe('<span></span>');
});

it('renders short string without truncation', function (): void {
    $html = makeColumn('Hello')->toEmbeddedHtml();

    expect($html)
        ->toContain('Hello')
        ->toContain('block truncate')
        ->not->toContain('cursor-pointer');
});

it('does not truncate exactly 24 characters', function (): void {
    $text = str_repeat('a', 24);
    $html = makeColumn($text)->toEmbeddedHtml();

    expect($html)
        ->toContain($text)
        ->not->toContain('data-record-id');
});

it('truncates text longer than 24 characters', function (): void {
    $text = str_repeat('a', 30);
    $html = makeColumn($text)->toEmbeddedHtml();

    expect($html)
        ->toContain(str_repeat('a', 24).'...')
        ->toContain('data-record-id')
        ->toContain('data-field')
        ->toContain('cursor-pointer');
});

it('renders array of scalars as comma-separated string', function (): void {
    expect(makeColumn(['a', 'b', 'c'])->toEmbeddedHtml())->toContain('a, b, c');
});

it('filters non-scalar values from arrays', function (): void {
    expect(makeColumn(['a', ['nested'], 'b'])->toEmbeddedHtml())->toContain('a, b');
});

it('strips HTML tags from strings', function (): void {
    expect(makeColumn('<b>bold</b> text')->toEmbeddedHtml())->toContain('bold text');
});

it('uses dataPath for data-field attribute when set', function (): void {
    $html = makeColumn(str_repeat('x', 30), 'custom_fields.msg')->toEmbeddedHtml();

    expect($html)->toContain('data-field="custom_fields.msg"');
});

it('uses column name for data-field attribute when dataPath is not set', function (): void {
    $html = makeColumn(str_repeat('x', 30))->toEmbeddedHtml();

    expect($html)->toContain('data-field="test_field"');
});
