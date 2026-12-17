<?php

declare(strict_types=1);

use FilaForms\Core\Filament\Resources\FormResource\Tables\FormsTable;
use FilaForms\Core\Filament\Resources\FormResource\Tables\SubmissionsTable;

mutates(FormsTable::class);
mutates(SubmissionsTable::class);

test('FormsTable source code does not contain hardcoded English labels', function (): void {
    $sourceCode = file_get_contents(__DIR__.'/../../src/Filament/Resources/FormResource/Tables/FormsTable.php');

    // Check that hardcoded strings are not present in the source
    expect($sourceCode)->not()->toContain("'Form slug copied'")
        ->and($sourceCode)->not()->toContain("->label('Public')")
        ->and($sourceCode)->not()->toContain("->label('Mode')")
        ->and($sourceCode)->not()->toContain("->label('Submissions')")
        ->and($sourceCode)->not()->toContain("->label('Display Mode')")
        ->and($sourceCode)->not()->toContain("'No forms yet'")
        ->and($sourceCode)->not()->toContain("'Get started by creating your first form.'");
});

test('SubmissionsTable source code does not contain hardcoded English labels', function (): void {
    $sourceCode = file_get_contents(__DIR__.'/../../src/Filament/Resources/FormResource/Tables/SubmissionsTable.php');

    // Check that hardcoded strings are not present in the source
    expect($sourceCode)->not()->toContain("->label('ID')")
        ->and($sourceCode)->not()->toContain("->label('User')")
        ->and($sourceCode)->not()->toContain("->label('Submitted At')")
        ->and($sourceCode)->not()->toContain("->label('Form')")
        ->and($sourceCode)->not()->toContain("->default('Anonymous')")
        ->and($sourceCode)->not()->toContain("'No submissions yet'")
        ->and($sourceCode)->not()->toContain("'Share your form to start collecting responses.'")
        ->and($sourceCode)->not()->toContain("'No forms selected'")
        ->and($sourceCode)->not()->toContain("'Select a form to view its submissions.'")
        ->and($sourceCode)->not()->toContain("->label('Registered Users Only')")
        ->and($sourceCode)->not()->toContain("->label('Anonymous Only')")
        ->and($sourceCode)->not()->toContain("->label('From')")
        ->and($sourceCode)->not()->toContain("->label('Until')");
});

test('translation keys exist for FormsTable labels', function (): void {
    // Test that all required translation keys exist
    expect(__('filaforms::admin.table.columns.slug'))->not()->toBe('filaforms::admin.table.columns.slug')
        ->and(__('filaforms::admin.table.columns.public'))->not()->toBe('filaforms::admin.table.columns.public')
        ->and(__('filaforms::admin.table.columns.display_mode'))->not()->toBe('filaforms::admin.table.columns.display_mode')
        ->and(__('filaforms::admin.table.columns.submissions_count'))->not()->toBe('filaforms::admin.table.columns.submissions_count')
        ->and(__('filaforms::admin.table.filters.public'))->not()->toBe('filaforms::admin.table.filters.public')
        ->and(__('filaforms::admin.table.filters.display_mode'))->not()->toBe('filaforms::admin.table.filters.display_mode')
        ->and(__('filaforms::admin.notifications.url_copied'))->not()->toBe('filaforms::admin.notifications.url_copied')
        ->and(__('filaforms::admin.table.empty_states.no_forms.heading'))->not()->toBe('filaforms::admin.table.empty_states.no_forms.heading')
        ->and(__('filaforms::admin.table.empty_states.no_forms.description'))->not()->toBe('filaforms::admin.table.empty_states.no_forms.description');
});

test('translation keys exist for SubmissionsTable labels', function (): void {
    // Test that all required translation keys exist for submissions table
    expect(__('filaforms::admin.submissions.columns.id'))->not()->toBe('filaforms::admin.submissions.columns.id')
        ->and(__('filaforms::admin.submissions.columns.user'))->not()->toBe('filaforms::admin.submissions.columns.user')
        ->and(__('filaforms::admin.submissions.columns.submitted_at'))->not()->toBe('filaforms::admin.submissions.columns.submitted_at')
        ->and(__('filaforms::admin.submissions.columns.form'))->not()->toBe('filaforms::admin.submissions.columns.form')
        ->and(__('filaforms::admin.submissions.filters.registered_users_only'))->not()->toBe('filaforms::admin.submissions.filters.registered_users_only')
        ->and(__('filaforms::admin.submissions.filters.anonymous_only'))->not()->toBe('filaforms::admin.submissions.filters.anonymous_only')
        ->and(__('filaforms::admin.submissions.filters.date.from'))->not()->toBe('filaforms::admin.submissions.filters.date.from')
        ->and(__('filaforms::admin.submissions.filters.date.until'))->not()->toBe('filaforms::admin.submissions.filters.date.until')
        ->and(__('filaforms::admin.submissions.default_user'))->not()->toBe('filaforms::admin.submissions.default_user')
        ->and(__('filaforms::admin.submissions.empty_states.no_submissions.heading'))->not()->toBe('filaforms::admin.submissions.empty_states.no_submissions.heading')
        ->and(__('filaforms::admin.submissions.empty_states.no_submissions.description'))->not()->toBe('filaforms::admin.submissions.empty_states.no_submissions.description')
        ->and(__('filaforms::admin.submissions.empty_states.no_form_selected.heading'))->not()->toBe('filaforms::admin.submissions.empty_states.no_form_selected.heading')
        ->and(__('filaforms::admin.submissions.empty_states.no_form_selected.description'))->not()->toBe('filaforms::admin.submissions.empty_states.no_form_selected.description');
});
