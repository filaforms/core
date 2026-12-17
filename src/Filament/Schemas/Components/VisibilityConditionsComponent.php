<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Schemas\Components;

use Closure;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Visibility\VisibilityConditionData;
use FilaForms\Core\Data\Visibility\VisibilityData;
use FilaForms\Core\Enums\FieldDataType;
use FilaForms\Core\Enums\VisibilityLogic;
use FilaForms\Core\Enums\VisibilityMode;
use FilaForms\Core\Enums\VisibilityOperator;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Services\FieldTypeManager;
use FilaForms\Core\Support\FormSchemaAdapter;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Spatie\LaravelData\DataCollection;

/**
 * Visibility conditions configuration component for FilaForms
 * Provides UI for configuring conditional field visibility using Custom Fields visibility system
 */
class VisibilityConditionsComponent extends Component
{
    protected string $view = 'filament-schemas::components.grid';

    public function __construct()
    {
        $this->schema([
            // Hidden field to store the actual VisibilityData
            Hidden::make('visibility')
                ->default(null)
                ->afterStateHydrated(function (mixed $state, Set $set): void {
                    // Convert VisibilityData to UI state
                    $this->hydrateVisibilityData($state, $set);
                })
                ->dehydrateStateUsing(function (mixed $state, Get $get): ?array {
                    // Convert UI state to VisibilityData format
                    return $this->dehydrateVisibilityData($get);
                }),

            Fieldset::make(__('filaforms::admin.visibility.fieldset_heading'))
                ->columns(2)
                ->schema([
                    Select::make('visibility_ui.mode')
                        ->label(__('filaforms::admin.visibility.mode.label'))
                        ->options(VisibilityMode::class)
                        ->default(VisibilityMode::ALWAYS_VISIBLE->value)
                        ->required()
                        ->afterStateHydrated(function (Select $component, mixed $state): void {
                            $component->state($state ?? VisibilityMode::ALWAYS_VISIBLE->value);
                        })
                        ->live()
                        ->afterStateUpdated(function (Get $get, Set $set): void {
                            // Set default logic when switching to conditional mode
                            if ($this->requiresConditions($get('visibility_ui.mode'))) {
                                if (blank($get('visibility_ui.logic'))) {
                                    $set('visibility_ui.logic', VisibilityLogic::ALL->value);
                                }

                                // Ensure at least one condition row exists with defaults.
                                // Every value-bearing key (value + the four type-specific
                                // virtual inputs) MUST be seeded with a placeholder so the
                                // matching components can $wire.entangle to a path that
                                // already exists. Without this, the visible Select / Toggle
                                // / TextInput accept the user's choice in Alpine but never
                                // push it to Livewire — saving silently strips the value.
                                if (empty($get('visibility_ui.conditions'))) {
                                    $defaultRow = self::blankConditionRow();

                                    $availableFields = $this->getAvailableFields($get);
                                    $firstFieldCode = array_key_first($availableFields);

                                    if ($firstFieldCode !== null) {
                                        $defaultRow['field_code'] = $firstFieldCode;

                                        // Set operator based on first field's type
                                        $operators = $this->getCompatibleOperatorsForFieldCode($firstFieldCode, $get);
                                        $defaultRow['operator'] = array_key_first($operators);
                                    }

                                    $set('visibility_ui.conditions', [$defaultRow]);
                                }
                            }
                        }),

                    Select::make('visibility_ui.logic')
                        ->label(__('filaforms::admin.visibility.logic.label'))
                        ->options(VisibilityLogic::class)
                        ->default(VisibilityLogic::ALL->value)
                        ->required()
                        ->live()
                        ->visible(fn (Get $get): bool => $this->requiresConditions($get('visibility_ui.mode'))),

                    Toggle::make('visibility_ui.always_save')
                        ->label(__('filaforms::admin.visibility.always_save.label'))
                        ->helperText(__('filaforms::admin.visibility.always_save.help'))
                        ->default(false)
                        ->visible(fn (Get $get): bool => $this->requiresConditions($get('visibility_ui.mode'))),

                    Repeater::make('visibility_ui.conditions')
                        ->label(__('filaforms::admin.visibility.conditions.label'))
                        ->schema([
                            Select::make('field_code')
                                ->label(__('filaforms::admin.visibility.field.label'))
                                ->options(fn (Get $get): array => $this->getAvailableFields($get))
                                ->required()
                                ->live()
                                ->searchable()
                                ->afterStateUpdated(fn (Get $get, Set $set) => $this->resetConditionValues($get, $set)),

                            Select::make('operator')
                                ->label(__('filaforms::admin.visibility.operator.label'))
                                ->options(fn (Get $get): array => $this->getCompatibleOperators($get))
                                ->default(fn (Get $get): ?string => array_key_first($this->getCompatibleOperators($get)))
                                ->required()
                                ->live()
                                ->afterStateUpdated(fn (Set $set) => $this->clearAllValueFields($set)),

                            // Hidden field to store the actual value
                            Hidden::make('value')->default(null),

                            // Each virtual value input is required when the chosen operator
                            // demands a comparison value (EQUALS, CONTAINS, GREATER_THAN, …).
                            // IS_EMPTY / IS_NOT_EMPTY skip the value entirely. Marking the
                            // input required here keeps the form from saving a half-finished
                            // condition row that would silently match nothing at runtime.

                            // Each value-input gets an explicit ->default() so newly-added
                            // Repeater rows include the key from the start. Filament's Select
                            // / Toggle / TextInput rely on $wire.entangle to two-way bind to
                            // the row's state path; if the key doesn't exist server-side at
                            // mount time, the user's choice never lands in Livewire.

                            // Single select for choice fields
                            Select::make('single_value')
                                ->label(__('filaforms::admin.visibility.value.label'))
                                ->default(null)
                                ->live()
                                ->searchable()
                                ->required(fn (Get $get): bool => $this->operatorRequiresValue($get('operator')))
                                ->options(fn (Get $get): array => $this->getFieldOptions($get))
                                ->visible(fn (Get $get): bool => $this->shouldShowSingleSelect($get))
                                ->placeholder(fn (Get $get): string => $this->getPlaceholder($get))
                                ->afterStateHydrated(fn (Select $component, Get $get): Select => $component->state($get('value')))
                                ->afterStateUpdated(fn (mixed $state, Set $set): mixed => $set('value', $state)),

                            // Multiple select for multi-choice fields
                            Select::make('multiple_values')
                                ->label(__('filaforms::admin.visibility.value.label'))
                                ->default([])
                                ->live()
                                ->searchable()
                                ->multiple()
                                ->required(fn (Get $get): bool => $this->operatorRequiresValue($get('operator')))
                                ->options(fn (Get $get): array => $this->getFieldOptions($get))
                                ->visible(fn (Get $get): bool => $this->shouldShowMultipleSelect($get))
                                ->placeholder(fn (Get $get): string => $this->getPlaceholder($get))
                                ->afterStateHydrated(fn (Select $component, Get $get): Select => $component->state(value($get('value')) ? (array) $get('value') : []))
                                ->afterStateUpdated(fn (array $state, Set $set): mixed => $set('value', $state)),

                            // Toggle for boolean fields — a Toggle is never "blank" (false
                            // is itself a meaningful state), so no required() predicate.
                            Toggle::make('boolean_value')
                                ->inline(false)
                                ->label(__('filaforms::admin.visibility.value.label'))
                                ->default(false)
                                ->live()
                                ->visible(fn (Get $get): bool => $this->shouldShowToggle($get))
                                ->afterStateHydrated(fn (Toggle $component, Get $get): Toggle => $component->state($get('value')))
                                ->afterStateUpdated(fn (bool $state, Set $set): mixed => $set('value', $state)),

                            // Text input for other fields. live(onBlur) is required so the
                            // value syncs to the canonical Hidden('value') before the user
                            // clicks Submit — without it the create-field action saved the
                            // condition row with value=null because afterStateUpdated never
                            // fired during the final save roundtrip.
                            TextInput::make('text_value')
                                ->label(__('filaforms::admin.visibility.value.label'))
                                ->placeholder(fn (Get $get): string => $this->getPlaceholder($get))
                                ->default(null)
                                ->live(onBlur: true)
                                ->required(fn (Get $get): bool => $this->operatorRequiresValue($get('operator')))
                                ->visible(fn (Get $get): bool => $this->shouldShowTextInput($get))
                                ->afterStateHydrated(fn (TextInput $component, Get $get): TextInput => $component->state($get('value') ?? ''))
                                ->afterStateUpdated(fn (mixed $state, Set $set): mixed => $set('value', $state)),
                        ])
                        ->columns(3)
                        ->defaultItems(1)
                        ->addActionLabel(__('filaforms::admin.visibility.conditions.add_condition'))
                        ->visible(fn (Get $get): bool => $this->requiresConditions($get('visibility_ui.mode')))
                        ->rule(function (Get $get): ?Closure {
                            if (! $this->requiresConditions($get('visibility_ui.mode'))) {
                                return null;
                            }

                            return function (string $attribute, ?array $value, Closure $fail): void {
                                if ($value === null || $value === []) {
                                    $fail(__('filaforms::admin.visibility.conditions.at_least_one_required'));
                                }
                            };
                        }),
                ])
                ->columns(1)
                ->visible(fn (Get $get): bool => filled($get('type'))),
        ]);

        $this->columnSpanFull();
    }

    /**
     * Hydrate VisibilityData into flat UI state
     */
    protected function hydrateVisibilityData(mixed $visibility, Set $set): void
    {
        if (in_array($visibility, [null, [], ''], true)) {
            $set('visibility_ui.mode', VisibilityMode::ALWAYS_VISIBLE->value);

            return;
        }

        // Handle both array and VisibilityData formats
        $visibilityData = $visibility instanceof VisibilityData
            ? $visibility
            : VisibilityData::from($visibility);

        // Always convert enums to string values for form state
        $set('visibility_ui.mode', $visibilityData->mode->value);
        $set('visibility_ui.logic', $visibilityData->logic->value);
        $set('visibility_ui.always_save', $visibilityData->alwaysSave);

        if ($visibilityData->conditions instanceof DataCollection) {
            $conditions = $visibilityData->conditions->toCollection()->map(function (mixed $condition): array {
                /** @var VisibilityConditionData $condition */
                return [
                    'field_code' => $condition->field_code,
                    'operator' => $condition->operator->value,
                    'value' => $condition->value,
                ];
            })->toArray();

            $set('visibility_ui.conditions', $conditions);
        }
    }

    /**
     * Dehydrate flat UI state back to VisibilityData format
     */
    protected function dehydrateVisibilityData(Get $get): ?array
    {
        $mode = $get('visibility_ui.mode');

        if (! $mode || $mode === VisibilityMode::ALWAYS_VISIBLE->value) {
            return null;
        }

        $conditions = [];
        $rawConditions = $get('visibility_ui.conditions') ?? [];

        foreach ($rawConditions as $condition) {
            if (empty($condition['field_code'])) {
                continue;
            }

            if (empty($condition['operator'])) {
                continue;
            }

            $operator = VisibilityOperator::from($condition['operator']);

            $conditions[] = [
                'field_code' => $condition['field_code'],
                'operator' => $condition['operator'],
                'value' => $operator->requiresValue()
                    ? $this->resolveConditionValue($condition)
                    : null,
            ];
        }

        if ($conditions === []) {
            return null;
        }

        return [
            'mode' => $mode,
            'logic' => $get('visibility_ui.logic') ?? VisibilityLogic::ALL->value,
            'conditions' => $conditions,
            'always_save' => $get('visibility_ui.always_save') ?? false,
        ];
    }

    /**
     * Shape of an empty visibility-condition row. All value-bearing keys must
     * be present from row creation so the visible value inputs can entangle
     * (two-way bind) reliably — otherwise the user's choice lives in Alpine
     * state but never lands in Livewire and the save strips the value.
     *
     * Static + public so the contract can be pinned by a focused unit test
     * without needing to instantiate the full schema component.
     *
     * @return array<string, mixed>
     */
    public static function blankConditionRow(): array
    {
        return [
            'field_code' => null,
            'operator' => null,
            'value' => null,
            'single_value' => null,
            'multiple_values' => [],
            'boolean_value' => false,
            'text_value' => null,
        ];
    }

    /**
     * Resolve the comparison value for a condition row, falling back to the
     * type-specific virtual inputs (single_value/multiple_values/boolean_value/
     * text_value) when the canonical `value` Hidden is still blank. This is the
     * safety net for cases where the virtual editor never fired its
     * afterStateUpdated -> $set('value', ...) sync before form submit (e.g. a
     * non-live() input or a user who clicked Submit before debounce).
     *
     * @param  array<string, mixed>  $condition
     */
    protected function resolveConditionValue(array $condition): mixed
    {
        $canonical = $condition['value'] ?? null;

        if (! in_array($canonical, [null, '', []], true)) {
            return $canonical;
        }

        foreach (['single_value', 'multiple_values', 'boolean_value', 'text_value'] as $virtual) {
            if (! array_key_exists($virtual, $condition)) {
                continue;
            }

            $candidate = $condition[$virtual];

            if (in_array($candidate, [null, '', []], true)) {
                continue;
            }

            return $candidate;
        }

        return $canonical;
    }

    /**
     * Check if visibility mode requires conditions
     */
    protected function requiresConditions(mixed $mode): bool
    {
        if (in_array($mode, [null, '', '0'], true)) {
            return false;
        }

        // Handle both string values and enum objects
        if ($mode instanceof VisibilityMode) {
            return $mode->requiresConditions();
        }

        return VisibilityMode::tryFrom($mode)?->requiresConditions() ?? false;
    }

    /**
     * Check if operator requires a value
     */
    protected function operatorRequiresValue(mixed $operator): bool
    {
        if (in_array($operator, [null, '', '0'], true)) {
            return false;
        }

        // Handle both string values and enum objects
        if ($operator instanceof VisibilityOperator) {
            return $operator->requiresValue();
        }

        return VisibilityOperator::tryFrom($operator)?->requiresValue() ?? false;
    }

    /**
     * Get field type data for a given field code
     */
    protected function getFieldTypeData(Get $get): ?object
    {
        $fieldCode = $get('field_code');
        if (blank($fieldCode)) {
            return null;
        }

        $schema = $this->getFormSchemaData();
        if (! $schema instanceof FormSchemaData) {
            return null;
        }

        $field = $schema->getAllFields()
            ->toCollection()
            ->firstWhere('code', $fieldCode);

        if ($field === null) {
            return null;
        }

        return app(FieldTypeManager::class)->get($field->type);
    }

    /**
     * Get compatible operators for the selected field type
     *
     * @return array<string, string>
     */
    protected function getCompatibleOperators(Get $get): array
    {
        $fieldData = $this->getFieldTypeData($get);

        return $fieldData
            ? $fieldData->dataType->getCompatibleOperatorOptions()
            : VisibilityOperator::options();
    }

    /**
     * Get compatible operators for a specific field code
     *
     * @return array<string, string>
     */
    protected function getCompatibleOperatorsForFieldCode(string $fieldCode, Get $get): array
    {
        $schema = $this->getFormSchemaData();
        if (! $schema instanceof FormSchemaData) {
            return VisibilityOperator::options();
        }

        $field = $schema->getAllFields()
            ->toCollection()
            ->firstWhere('code', $fieldCode);

        if ($field === null) {
            return VisibilityOperator::options();
        }

        $fieldTypeData = app(FieldTypeManager::class)->get($field->type);

        return $fieldTypeData
            ? $fieldTypeData->dataType->getCompatibleOperatorOptions()
            : VisibilityOperator::options();
    }

    /**
     * Check if single select should be shown
     */
    protected function shouldShowSingleSelect(Get $get): bool
    {
        if (! $this->operatorRequiresValue($get('operator'))) {
            return false;
        }

        $fieldData = $this->getFieldTypeData($get);
        if ($fieldData === null) {
            return false;
        }

        if (! $fieldData->dataType->isChoiceField()) {
            return false;
        }

        $operator = $get('operator');
        if (! $fieldData->dataType->isMultiChoiceField()) {
            return true;
        }

        return ! $this->isContainsOperator($operator);
    }

    /**
     * Check if multiple select should be shown
     */
    protected function shouldShowMultipleSelect(Get $get): bool
    {
        if (! $this->operatorRequiresValue($get('operator'))) {
            return false;
        }

        $fieldData = $this->getFieldTypeData($get);
        if ($fieldData === null) {
            return false;
        }

        return $fieldData->dataType->isMultiChoiceField() &&
               $this->isContainsOperator($get('operator'));
    }

    /**
     * Check if toggle should be shown
     */
    protected function shouldShowToggle(Get $get): bool
    {
        if (! $this->operatorRequiresValue($get('operator'))) {
            return false;
        }

        $fieldData = $this->getFieldTypeData($get);

        return $fieldData && $fieldData->dataType === FieldDataType::BOOLEAN;
    }

    /**
     * Check if text input should be shown
     */
    protected function shouldShowTextInput(Get $get): bool
    {
        if (! $this->operatorRequiresValue($get('operator'))) {
            return false;
        }

        $fieldData = $this->getFieldTypeData($get);
        if ($fieldData === null) {
            return true; // Default to text input
        }

        return ! $fieldData->dataType->isChoiceField() &&
               $fieldData->dataType !== FieldDataType::BOOLEAN;
    }

    /**
     * Check if operator is CONTAINS or NOT_CONTAINS
     */
    protected function isContainsOperator(?string $operator): bool
    {
        return in_array($operator, [
            VisibilityOperator::CONTAINS->value,
            VisibilityOperator::NOT_CONTAINS->value,
        ], true);
    }

    /**
     * Get field options for choice fields
     *
     * @return array<string, string>
     */
    protected function getFieldOptions(Get $get): array
    {
        $fieldCode = $get('field_code');
        if (blank($fieldCode)) {
            return [];
        }

        $schema = $this->getFormSchemaData();
        if (! $schema instanceof FormSchemaData) {
            return [];
        }

        $field = $schema->getAllFields()
            ->toCollection()
            ->firstWhere('code', $fieldCode);

        if ($field === null || $field->options->count() === 0) {
            return [];
        }

        // Convert options to array format [value => value]
        return $field->options
            ->toCollection()
            ->pluck('value', 'value')
            ->toArray();
    }

    /**
     * Get context-aware placeholder text
     */
    protected function getPlaceholder(Get $get): string
    {
        if (blank($get('field_code'))) {
            return __('filaforms::admin.visibility.placeholders.select_field_first');
        }

        if (blank($get('operator'))) {
            return __('filaforms::admin.visibility.placeholders.select_operator_first');
        }

        $fieldData = $this->getFieldTypeData($get);
        if ($fieldData === null) {
            return __('filaforms::admin.visibility.placeholders.enter_comparison_value');
        }

        if ($fieldData->dataType->isChoiceField()) {
            return $this->shouldShowMultipleSelect($get)
                ? __('filaforms::admin.visibility.placeholders.select_one_or_more')
                : __('filaforms::admin.visibility.placeholders.select_option');
        }

        return match ($fieldData->dataType) {
            FieldDataType::NUMERIC, FieldDataType::FLOAT => __('filaforms::admin.visibility.placeholders.enter_number'),
            FieldDataType::DATE, FieldDataType::DATE_TIME => __('filaforms::admin.visibility.placeholders.enter_date'),
            FieldDataType::BOOLEAN => __('filaforms::admin.visibility.placeholders.toggle_value'),
            default => __('filaforms::admin.visibility.placeholders.enter_comparison_value'),
        };
    }

    /**
     * Reset condition values when field changes
     */
    protected function resetConditionValues(Get $get, Set $set): void
    {
        $this->clearAllValueFields($set);
        $set('operator', array_key_first($this->getCompatibleOperators($get)));
    }

    /**
     * Clear all value input fields
     */
    protected function clearAllValueFields(Set $set): void
    {
        $set('value', null);
        $set('text_value', null);
        $set('boolean_value', false);
        $set('single_value', null);
        $set('multiple_values', []);
    }

    /**
     * Get the form schema data from the Livewire component.
     * Supports both database-backed mode (Form model) and standalone mode (formSchema array).
     */
    protected function getFormSchemaData(): ?FormSchemaData
    {
        $livewire = $this->getLivewire();

        // Method 1: Check for formSchema array (standalone mode)
        // This must be checked first because in standalone mode, form may be null or not persisted
        if (property_exists($livewire, 'formSchema') && is_array($livewire->formSchema) && $livewire->formSchema !== []) {
            return FormSchemaAdapter::fromJson($livewire->formSchema)->getSchema();
        }

        // Method 2: Fall back to Form model (database mode)
        if (property_exists($livewire, 'form') && $livewire->form instanceof Form && $livewire->form->exists) {
            return $livewire->form->getFormSchema();
        }

        return null;
    }

    /**
     * Get available fields for condition selection
     *
     * @return array<string, string>
     */
    protected function getAvailableFields(Get $get): array
    {
        $schema = $this->getFormSchemaData();

        if (! $schema instanceof FormSchemaData) {
            return [];
        }

        // Get current field code from Livewire component data (mountedTableActionData)
        $livewire = $this->getLivewire();
        $currentFieldCode = $livewire->mountedTableActionData['code'] ?? $get('code') ?? null;

        $fields = $schema->getAllFields()
            ->toCollection()
            ->filter(fn (mixed $field): bool => $field->active);

        if ($currentFieldCode !== null) {
            $fields = $fields->where('code', '!=', $currentFieldCode);
        }

        return $fields
            ->mapWithKeys(fn (mixed $field): array => [$field->code => $field->label])
            ->toArray();
    }

    public static function make(): static
    {
        return app(static::class);
    }
}
