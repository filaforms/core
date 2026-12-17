<?php

declare(strict_types=1);

namespace FilaForms\Core\Services;

use Closure;
use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FieldTypeData;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Visibility\VisibilityData;
use FilaForms\Core\Enums\FieldDataType;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\Enums\FormFieldWidth;
use FilaForms\Core\Enums\FormLayout;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Core\Rules\UniqueFormField;
use FilaForms\Core\Services\Visibility\AlpineVisibilityGenerator;
use FilaForms\Core\Services\Visibility\VisibilityEvaluator;
use FilaForms\Core\Support\Features;
use FilaForms\Core\Support\FileStorage;
use FilaForms\Core\Tables\Columns\ExpandableTextColumn;
use Filament\Actions\Exports\ExportColumn;
use Filament\Forms\Components\Field;
use Filament\Infolists\Components\Entry;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\Column;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\LaravelData\DataCollection;

/**
 * Component factory for FilaForms
 *
 * Creates Filament components (form, table, infolist) from FilaForms field data.
 * Note: Static caching removed for Laravel Octane compatibility.
 */
final class ComponentFactory
{
    public function __construct(
        private FieldTypeManager $fieldTypeManager,
        private VisibilityEvaluator $visibilityEvaluator,
        private AlpineVisibilityGenerator $visibilityGenerator
    ) {}

    /**
     * Create a Filament form component from FilaForms field data
     *
     * @param  Collection<int, FormFieldData>|null  $allFields
     */
    public function createFormComponent(FormFieldData $field, ?Form $form = null, ?Collection $allFields = null): ?Field
    {
        $fieldTypeInstance = $this->fieldTypeManager->get($field->type);

        if (! $fieldTypeInstance instanceof FieldTypeData) {
            return null;
        }

        $formComponentDefinition = $fieldTypeInstance->formComponent;

        if ($formComponentDefinition === null) {
            return null;
        }

        if ($formComponentDefinition instanceof Closure) {
            $component = $formComponentDefinition($field);
        } else {
            /** @var FormComponentInterface $formComponent */
            $formComponent = app($formComponentDefinition);
            $component = $formComponent->create($field);
        }

        return $this->configureFormComponent($component, $field, $form, $allFields);
    }

    /**
     * Create a Filament table column from FilaForms field data
     */
    public function createTableColumn(FormFieldData $field): ?Column
    {
        $fieldTypeInstance = $this->fieldTypeManager->get($field->type);

        if (! $fieldTypeInstance instanceof FieldTypeData) {
            return null;
        }

        $tableColumnDefinition = $fieldTypeInstance->tableColumn;

        // Use field type's tableColumn if defined, otherwise default to ExpandableTextColumn
        if ($tableColumnDefinition instanceof Closure) {
            $column = $tableColumnDefinition($field);
        } else {
            $column = ExpandableTextColumn::make($field->code);
        }

        return $this->configureTableColumn($column, $field);
    }

    /**
     * Create a Filament table filter from FilaForms field data
     *
     * Returns null when the field type is not filterable, so callers can map
     * over every field and discard the nulls.
     */
    public function createTableFilter(FormFieldData $field): ?BaseFilter
    {
        $fieldTypeInstance = $this->fieldTypeManager->get($field->type);

        if (! $fieldTypeInstance instanceof FieldTypeData) {
            return null;
        }

        // Codes are generated, but a hand-edited one must never reach a JSON path.
        if (preg_match('/^\w+$/', $field->code) !== 1) {
            return null;
        }

        $tableFilterDefinition = $fieldTypeInstance->tableFilter;

        if ($tableFilterDefinition instanceof Closure) {
            return $tableFilterDefinition($field);
        }

        if (! $fieldTypeInstance->filterable) {
            return null;
        }

        return $this->buildChoiceFilter($field, $fieldTypeInstance);
    }

    /**
     * Create a Filament infolist entry from FilaForms field data
     */
    public function createInfolistEntry(FormFieldData $field): ?Entry
    {
        $fieldTypeInstance = $this->fieldTypeManager->get($field->type);

        if (! $fieldTypeInstance instanceof FieldTypeData) {
            return null;
        }

        $infolistEntryDefinition = $fieldTypeInstance->infolistEntry;

        // Use field type's infolistEntry if defined, otherwise default to TextEntry
        $entry = $infolistEntryDefinition instanceof Closure ? $infolistEntryDefinition($field) : TextEntry::make($field->code);

        return $this->configureInfolistEntry($entry, $field);
    }

    /**
     * Check if a field type has a custom infolist entry definition
     */
    public function hasCustomInfolistEntry(string $fieldType): bool
    {
        $fieldTypeData = $this->fieldTypeManager->get($fieldType);

        return $fieldTypeData instanceof FieldTypeData && $fieldTypeData->infolistEntry instanceof Closure;
    }

    /**
     * Create a Filament export column from FilaForms field data
     */
    public function createExportColumn(FormFieldData $field): ExportColumn
    {
        return ExportColumn::make($field->code)
            ->label($field->label)
            ->state(function (FormSubmission $record) use ($field): mixed {
                // Extract field value from submission data
                $submissionData = $record->data ?? [];
                $value = $submissionData['custom_fields'][$field->code] ?? null;

                // Format based on field type
                return $this->neutraliseFormula($this->formatExportValue($value, $field));
            });
    }

    private function neutraliseFormula(mixed $value): mixed
    {
        if (is_string($value) && ! is_numeric($value) && preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Configure form component with FilaForms-specific settings
     *
     * @param  Collection<int, FormFieldData>|null  $allFields
     */
    private function configureFormComponent(Field $component, FormFieldData $field, ?Form $form = null, ?Collection $allFields = null): Field
    {
        $component = $component
            ->label($field->label)
            ->helperText($field->description)
            ->required($field->isRequired())
            ->when($field->placeholder && method_exists($component, 'placeholder'), function (Field $comp) use ($field): Field {
                /** @phpstan-ignore-next-line */
                return $comp->placeholder($field->placeholder);
            })
            ->when(
                Features::enabled(FilaFormsFeature::FIELD_UI_WIDTH_CONTROL) && $field->width !== '100',
                function (Field $comp) use ($field): Field {
                    $width = FormFieldWidth::from($field->width);

                    return $comp->columnSpan(['md' => $width->getSpanValue()]);
                },
                fn (Field $comp): Field => $comp->columnSpanFull()
            )
            ->when($field->validationRules->count() > 0, fn (Field $comp): Field => $comp->rules($this->convertValidationRules($field->validationRules, $field, $form)));

        // Apply horizontal layout (inline labels) when configured
        if ($form instanceof Form && $form->settings->experience->formLayout === FormLayout::Horizontal) {
            $component->inlineLabel();
        }

        // Apply conditional visibility if feature is enabled
        if (Features::enabled(FilaFormsFeature::FIELD_CONDITIONAL_VISIBILITY) && $allFields instanceof Collection) {
            return $this->applyVisibilityConditions($component, $field, $allFields);
        }

        return $component;
    }

    /**
     * Apply visibility conditions to a form component
     *
     * @param  Collection<int, FormFieldData>  $allFields
     */
    private function applyVisibilityConditions(Field $component, FormFieldData $field, Collection $allFields): Field
    {
        if (! $field->visibility instanceof VisibilityData) {
            return $component;
        }

        if (! $this->visibilityEvaluator->hasVisibilityConditions($field)) {
            return $component;
        }

        // Build visibility expression using FilaForms own visibility service
        $jsExpression = $this->visibilityGenerator->buildVisibilityExpression($field, $allFields, 'custom_fields');

        if (! $jsExpression) {
            return $component;
        }

        // Check if this field has dependent fields (other fields depend on it)
        $dependencies = $this->visibilityEvaluator->calculateDependencies($allFields);
        $isDependency = isset($dependencies[$field->code]);

        // Apply visibility and make field live if needed
        return $component
            ->visibleJs($jsExpression)
            ->when($isDependency, fn (Field $comp): Field => $comp->live());
    }

    /**
     * Convert validation rules DataCollection to array format for Filament
     */
    private function convertValidationRules(DataCollection $validationRules, FormFieldData $field, ?Form $form = null): array
    {
        return $validationRules->toCollection()->map(function (ValidationRuleData $rule) use ($field, $form): UniqueFormField|string {
            // Handle special validation rules that require specific parameters
            if ($rule->name === 'unique' && $rule->parameters === [] && $form instanceof Form) {
                // Use our custom UniqueFormField validation rule
                return new UniqueFormField($field->code, $form->id);
            }

            if ($rule->parameters === []) {
                return $rule->name;
            }

            return $rule->name.':'.implode(',', $rule->parameters);
        })->toArray();
    }

    /**
     * Configure table column with FilaForms-specific settings
     */
    private function buildChoiceFilter(FormFieldData $field, FieldTypeData $fieldType): SelectFilter
    {
        $path = 'data->custom_fields->'.$field->code;
        $matchesArrayValue = $fieldType->dataType === FieldDataType::MULTI_CHOICE;

        return SelectFilter::make('ff_'.$field->code)
            ->label($field->label)
            ->options($this->filterOptions($field))
            ->multiple()
            ->query(function (Builder $query, array $data) use ($path, $matchesArrayValue): Builder {
                $values = array_filter((array) ($data['values'] ?? []));

                if ($values === []) {
                    return $query;
                }

                return $query->where(function (Builder $query) use ($values, $path, $matchesArrayValue): void {
                    foreach ($values as $value) {
                        $matchesArrayValue
                            ? $query->orWhereJsonContains($path, $value)
                            : $query->orWhere($path, $value);
                    }
                });
            });
    }

    /** @return array<string, string> */
    private function filterOptions(FormFieldData $field): array
    {
        return $field->options
            ->toCollection()
            ->mapWithKeys(fn (FormFieldOptionData $option): array => [$option->value => $option->getLabel()])
            ->all();
    }

    private function configureTableColumn(Column $column, FormFieldData $field): Column
    {
        $column
            ->name($field->code)
            ->label($field->label)
            ->sortable(false) // Disable sorting on JSON data fields to prevent SQL errors
            ->toggleable();

        if ($this->isSearchableField($field)) {
            $jsonPath = 'data->custom_fields->'.$field->code;

            $column->searchable(query: function (Builder $query, string $search) use ($jsonPath): Builder {
                return $query->orWhere($jsonPath, 'like', sprintf('%%%s%%', $search));
            });
        }

        return $column;
    }

    /**
     * Configure infolist entry with FilaForms-specific settings
     */
    private function configureInfolistEntry(Entry $entry, FormFieldData $field): Entry
    {
        $entry = $entry
            ->name($field->code)
            ->label($field->label);

        if ($entry instanceof TextEntry) {
            $entry->formatStateUsing(function (mixed $state): ?string {
                if ($state === null) {
                    return null;
                }

                if (is_bool($state)) {
                    return $state ? (string) __('filaforms::admin.common.yes') : (string) __('filaforms::admin.common.no');
                }

                if (is_array($state)) {
                    $scalars = array_filter($state, static fn (mixed $value): bool => is_scalar($value));

                    if ($scalars === []) {
                        return null;
                    }

                    return implode(', ', array_map(static fn (mixed $value): string => strip_tags((string) $value), $scalars));
                }

                if (is_scalar($state)) {
                    return strip_tags((string) $state);
                }

                return null;
            });
        }

        return $entry;
    }

    /**
     * Format value for export based on field type
     */
    private function formatExportValue(mixed $value, FormFieldData $field): mixed
    {
        if ($value === null) {
            return '';
        }

        return match ($field->type) {
            'select', 'radio' => $value,
            'multi-select', 'checkbox-list', 'tags-input' => is_array($value) ? implode(', ', $value) : $value,
            'checkbox', 'toggle' => $value ? (string) __('filaforms::admin.common.yes') : (string) __('filaforms::admin.common.no'),
            'date' => $value ? date('Y-m-d', strtotime($value)) : '',
            'date-time' => $value ? date('Y-m-d H:i:s', strtotime($value)) : '',
            'file-upload', 'signature' => $this->formatFileExportValue($value),
            default => (string) $value,
        };
    }

    private function formatFileExportValue(mixed $value): string
    {
        $file = app(FileStorage::class)->resolve($value);

        return $file['original_name'] ?? '';
    }

    /**
     * Check if field should be searchable in tables
     */
    private function isSearchableField(FormFieldData $field): bool
    {
        return $this->fieldTypeManager->typeSupports($field->type, 'searchable');
    }
}
