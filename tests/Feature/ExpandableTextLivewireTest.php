<?php

declare(strict_types=1);

use FilaForms\Core\Filament\Resources\FormResource\RelationManagers\SubmissionsRelationManager;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Core\Tables\Columns\ExpandableTextColumn;
use FilaForms\Core\Tests\Fixtures\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

mutates(ExpandableTextColumn::class);

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());

    $this->form = Form::factory()->create();
    $this->submission = FormSubmission::factory()->create([
        'form_id' => $this->form->id,
        'data' => [
            'custom_fields' => [
                'name' => 'Jane Doe',
                'message' => '<p>Hello <b>world</b></p>',
                'active' => true,
                'inactive' => false,
                'tags' => ['laravel', 'filament'],
                'nested' => [
                    'key' => 'deep value',
                ],
            ],
        ],
    ]);
});

function submissionManager(): Testable
{
    return Livewire::test(SubmissionsRelationManager::class, [
        'ownerRecord' => test()->form,
        'pageClass' => 'test',
    ]);
}

it('returns string value from submission data', function (): void {
    submissionManager()
        ->call('getExpandedText', $this->submission->id, 'custom_fields.name')
        ->assertReturned('Jane Doe');
});

it('returns empty string for missing field', function (): void {
    submissionManager()
        ->call('getExpandedText', $this->submission->id, 'custom_fields.nonexistent')
        ->assertReturned('');
});

it('returns Yes for boolean true', function (): void {
    submissionManager()
        ->call('getExpandedText', $this->submission->id, 'custom_fields.active')
        ->assertReturned('Yes');
});

it('returns No for boolean false', function (): void {
    submissionManager()
        ->call('getExpandedText', $this->submission->id, 'custom_fields.inactive')
        ->assertReturned('No');
});

it('returns comma-separated string for array value', function (): void {
    submissionManager()
        ->call('getExpandedText', $this->submission->id, 'custom_fields.tags')
        ->assertReturned('laravel, filament');
});

it('strips HTML tags from value', function (): void {
    submissionManager()
        ->call('getExpandedText', $this->submission->id, 'custom_fields.message')
        ->assertReturned('Hello world');
});

it('returns empty string for non-existent record', function (): void {
    submissionManager()
        ->call('getExpandedText', '01JNONEXISTENT000000000000', 'custom_fields.name')
        ->assertReturned('');
});

it('resolves nested field path via data_get', function (): void {
    submissionManager()
        ->call('getExpandedText', $this->submission->id, 'custom_fields.nested.key')
        ->assertReturned('deep value');
});

it('returns empty string for a submission of another form', function (): void {
    $otherSubmission = FormSubmission::factory()->create([
        'form_id' => Form::factory()->create()->id,
        'data' => ['custom_fields' => ['name' => 'Other Tenant Secret']],
    ]);

    submissionManager()
        ->call('getExpandedText', $otherSubmission->id, 'custom_fields.name')
        ->assertReturned('');
});
