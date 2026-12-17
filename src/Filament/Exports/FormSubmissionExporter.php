<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Exports;

use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\FilaForms;
use FilaForms\Core\Services\ComponentFactory;
use FilaForms\Core\Support\Features;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Context;

/**
 * Dynamic form submission exporter using ComponentFactory
 */
class FormSubmissionExporter extends Exporter
{
    protected static ?string $model = null;

    public static function getModel(): string
    {
        return FilaForms::submissionModel();
    }

    public static function modifyQuery(Builder $query): Builder
    {
        return $query->with('user:id,name');
    }

    public static function getColumns(): array
    {
        $currentFormId = Context::get('ff_current_form_id');

        return [
            ...Features::enabled(FilaFormsFeature::SUBMISSION_SEQUENTIAL_NUMBER)
                ? [ExportColumn::make('number')->label('#')]
                : [],
            ExportColumn::make('id')
                ->label(__('filaforms::admin.export.columns.submission_id')),
            ExportColumn::make('user.name')
                ->label(__('filaforms::admin.export.columns.user'))
                ->state(fn (mixed $record): string => $record->user->name ?? __('filaforms::admin.submissions.default_user')),
            ExportColumn::make('created_at')
                ->label(__('filaforms::admin.export.columns.submitted_at')),

            ...self::getCustomFieldColumns($currentFormId),
        ];
    }

    private static function getCustomFieldColumns(string|int|null $currentFormId): array
    {
        // Return empty array if no form ID context is available
        if ($currentFormId === null) {
            return [];
        }

        // Try to get form from first submission record (if any exist)
        $formModel = FilaForms::formModel();
        $form = $formModel::firstWhere('id', $currentFormId);

        // Return empty array if form not found
        if (! $form) {
            return [];
        }

        $componentFactory = app(ComponentFactory::class);
        $columns = [];

        foreach ($form->getFormSchema()->sections as $section) {
            foreach ($section->getActiveFields() as $field) {
                $columns[] = $componentFactory->createExportColumn($field);
            }
        }

        return $columns;
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = __('filaforms::admin.export.notifications.completed', [
            'count' => number_format($export->successful_rows),
            'rows' => trans_choice('filaforms::admin.export.row_unit', $export->successful_rows),
        ]);

        if (($failedRowsCount = $export->getFailedRowsCount()) !== 0) {
            $body .= ' '.__('filaforms::admin.export.notifications.failed', [
                'count' => number_format($failedRowsCount),
                'rows' => trans_choice('filaforms::admin.export.row_unit', $failedRowsCount),
            ]);
        }

        return $body;
    }
}
