<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Resources\FormResource\Actions;

use FilaForms\Core\Filament\Resources\FormResource\Schemas\SubmissionSchemaBuilder;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;

/**
 * Optimized ViewAction for Form Submissions
 *
 * Extends Filament's built-in ViewAction with ultra-performance optimizations.
 * Displays submission data in a modal with dynamic infolist entries based on
 * the form's field schema definition.
 */
class ViewFormSubmissionAction extends ViewAction
{
    /**
     * Create action instance configured for a specific form
     */
    public static function makeForForm(Form $form): static
    {
        return static::make()
            ->modalHeading(fn (FormSubmission $record): string => __('filaforms::admin.submission_view.modal_heading', ['id' => $record->id]))
            ->slideOver()
            ->schema(fn (): array => static::buildDynamicSchema($form));
    }

    /**
     * Build optimized dynamic schema for modal display
     *
     * Prepends submission metadata entries, then delegates dynamic
     * field sections to SubmissionSchemaBuilder.
     */
    public static function buildDynamicSchema(Form $form): array
    {
        $metadataEntries = [
            TextEntry::make('user.name')
                ->label(__('filaforms::admin.submission_view.submitted_by'))
                ->default(__('filaforms::admin.submissions.default_user')),

            TextEntry::make('created_at')
                ->label(__('filaforms::admin.submission_view.submitted_at'))
                ->dateTime(),
        ];

        return [
            ...$metadataEntries,
            ...SubmissionSchemaBuilder::buildFieldSchema($form),
        ];
    }
}
