<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Resources\FormResource\Tables;

use Closure;
use FilaForms\Core\Data\Fields\FieldTypeData;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\FilaForms;
use FilaForms\Core\FilaFormsPlugin;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Services\ComponentFactory;
use FilaForms\Core\Services\FieldTypeManager;
use FilaForms\Core\Support\Features;
use FilaForms\Core\Tables\Columns\ExpandableTextColumn;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Context;

class SubmissionsTable
{
    public static function configure(Table $table, ?Form $form = null): Table
    {
        if (! $form instanceof Form) {
            return self::configureEmptyState($table);
        }

        Context::add('ff_current_form_id', $form->id);

        $tableColumns = self::getTableColumns($form);
        $requiredRelationships = self::getRequiredRelationships($form);

        $table = $table
            ->query(FilaForms::submissionModel()::where('form_id', $form->id))
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(array_merge(['user:id,name'], $requiredRelationships)))
            ->reorderableColumns()
            ->columnManagerColumns(2)
            ->deferLoading()
            ->columns([
                TextColumn::make('number')
                    ->label('#')
                    ->sortable()
                    ->searchable()
                    ->visible(fn (): bool => Features::enabled(FilaFormsFeature::SUBMISSION_SEQUENTIAL_NUMBER)),
                TextColumn::make('id')
                    ->label(__('filaforms::admin.submissions.columns.id'))
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.name')
                    ->label(__('filaforms::admin.submissions.columns.user'))
                    ->default(__('filaforms::admin.submissions.default_user'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                ...$tableColumns,
                TextColumn::make('created_at')
                    ->label(__('filaforms::admin.submissions.columns.submitted_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters(self::getFilters($form))
            ->filtersFormColumns(2)
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(__('filaforms::admin.submissions.empty_states.no_submissions.heading'))
            ->emptyStateDescription(__('filaforms::admin.submissions.empty_states.no_submissions.description'))
            ->emptyStateIcon('heroicon-o-inbox');

        $configurator = FilaFormsPlugin::get()?->getSubmissionsTableConfigurator();

        if ($configurator instanceof Closure) {
            return $configurator($table);
        }

        return $table;
    }

    protected static function configureEmptyState(Table $table): Table
    {
        return $table
            ->query(FilaForms::submissionModel()::query())
            ->columns([
                TextColumn::make('id')->label(__('filaforms::admin.submissions.columns.id'))->sortable(),
                TextColumn::make('form.name')->label(__('filaforms::admin.submissions.columns.form'))->sortable()->searchable(),
                TextColumn::make('created_at')->label(__('filaforms::admin.submissions.columns.submitted_at'))->dateTime()->sortable(),
            ])
            ->emptyStateHeading(__('filaforms::admin.submissions.empty_states.no_form_selected.heading'))
            ->emptyStateDescription(__('filaforms::admin.submissions.empty_states.no_form_selected.description'))
            ->emptyStateIcon('heroicon-o-inbox');
    }

    /**
     * Get table columns for the form
     *
     * Note: No static caching for Octane compatibility.
     * ComponentFactory and FieldTypeManager use instance-level once() caching.
     */
    protected static function getTableColumns(Form $form): array
    {
        $formSchema = $form->getFormSchema();
        $componentFactory = app(ComponentFactory::class);
        $tableColumns = [];

        foreach ($formSchema->sections as $section) {
            foreach ($section->getActiveFields() as $field) {
                $column = $componentFactory->createTableColumn($field);

                if ($column === null) {
                    continue;
                }

                $dataPath = 'custom_fields.'.$field->code;

                if ($column instanceof ExpandableTextColumn) {
                    $column->dataPath($dataPath);
                    $column->state(function (mixed $record) use ($dataPath): mixed {
                        return data_get($record->data, $dataPath);
                    });
                }

                $tableColumns[] = $column;
            }
        }

        return $tableColumns;
    }

    /**
     * Collect eager-load relationships declared by field types
     *
     * @return array<int, string>
     */
    protected static function getRequiredRelationships(Form $form): array
    {
        $fieldTypeManager = app(FieldTypeManager::class);
        $relationships = [];

        foreach ($form->getFormSchema()->sections as $section) {
            foreach ($section->getActiveFields() as $field) {
                $fieldTypeData = $fieldTypeManager->get($field->type);

                if ($fieldTypeData instanceof FieldTypeData && $fieldTypeData->eagerLoad !== []) {
                    $relationships = array_merge($relationships, $fieldTypeData->eagerLoad);
                }
            }
        }

        return array_unique($relationships);
    }

    /**
     * @return array<int, mixed>
     */
    protected static function getFilters(Form $form): array
    {
        return [
            ...self::getBaseFilters(),
            ...self::getFieldFilters($form),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    protected static function getFieldFilters(Form $form): array
    {
        $componentFactory = app(ComponentFactory::class);
        $filters = [];

        foreach ($form->getFormSchema()->sections as $section) {
            foreach ($section->getActiveFields() as $field) {
                $filter = $componentFactory->createTableFilter($field);

                if ($filter === null) {
                    continue;
                }

                $filters[] = $filter;
            }
        }

        return $filters;
    }

    /**
     * @return array<int, mixed>
     */
    protected static function getBaseFilters(): array
    {
        return [
            Filter::make('has_user')
                ->query(fn (Builder $query) => $query->whereNotNull('user_id'))
                ->label(__('filaforms::admin.submissions.filters.registered_users_only')),
            Filter::make('anonymous')
                ->query(fn (Builder $query) => $query->whereNull('user_id'))
                ->label(__('filaforms::admin.submissions.filters.anonymous_only')),
            Filter::make('created_at')
                ->schema([
                    DatePicker::make('created_from')
                        ->label(__('filaforms::admin.submissions.filters.date.from')),
                    DatePicker::make('created_until')
                        ->label(__('filaforms::admin.submissions.filters.date.until')),
                ])
                ->query(function (Builder $query, array $data): Builder {
                    return $query
                        ->when(
                            $data['created_from'],
                            fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date),
                        )
                        ->when(
                            $data['created_until'],
                            fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date),
                        );
                }),
        ];
    }
}
