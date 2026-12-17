<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Schemas\Components;

use FilaForms\Core\Services\FieldTypeManager;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Spatie\LaravelData\DataCollection;

/**
 * Static validation component that works seamlessly with ValidationRuleData collection
 * Provides familiar UI while maintaining clean data structure
 */
class ValidationRulesComponent extends Component
{
    protected string $view = 'filament-schemas::components.grid';

    public function __construct()
    {
        $this->schema([
            // Hidden field to store the actual ValidationRuleData collection
            Hidden::make('validationRules')
                ->default([])
                ->dehydrateStateUsing(function (mixed $state, Get $get): array {
                    // Convert UI state to ValidationRuleData collection format
                    return $this->dehydrateValidationRules($get);
                }),

            Fieldset::make(__('filaforms::admin.validation.fieldset_heading'))
                ->afterStateHydrated(function (mixed $state, Set $set, Get $get): void {
                    // Convert ValidationRuleData collection to UI state
                    $this->hydrateValidationRules($get('validationRules'), $set);
                })
                ->schema(function (Get $get): array {
                    $fieldType = $get('type');
                    if (! $fieldType) {
                        return [];
                    }

                    return $this->buildValidationComponents($fieldType, $get);
                })
                ->columns(2)
                ->visible(fn (Get $get): bool => filled($get('type'))),
        ]);

        $this->columnSpanFull();
    }

    /**
     * Convert ValidationRuleData collection to flat UI state
     */
    protected function hydrateValidationRules(mixed $validationRules, Set $set): void
    {
        if (empty($validationRules)) {
            return;
        }

        // Handle both array and DataCollection formats
        $rules = $validationRules instanceof DataCollection
            ? $validationRules->toArray()
            : (is_array($validationRules) ? $validationRules : []);

        foreach ($rules as $rule) {
            $ruleName = $rule['name'] ?? $rule->name ?? null;
            $ruleParams = $rule['parameters'] ?? $rule->parameters ?? [];

            if (! $ruleName) {
                continue;
            }

            if (empty($ruleParams)) {
                // Boolean rules (required, unique, email, url)
                $set('validation.'.$ruleName, true);
            } else {
                // Rules with parameters (min, max, etc.)
                $set('validation.'.$ruleName, implode(',', $ruleParams));
            }
        }
    }

    /**
     * Convert flat UI state back to ValidationRuleData collection format
     */
    protected function dehydrateValidationRules(Get $get): array
    {
        $validationRules = [];
        $validationData = $get('validation') ?? [];

        foreach ($validationData as $ruleName => $ruleValue) {
            // Skip disabled/empty rules
            if ($ruleValue === false) {
                continue;
            }

            if ($ruleValue === null) {
                continue;
            }

            if ($ruleValue === '') {
                continue;
            }

            if ($ruleValue === '0') {
                continue;
            }

            $parameters = [];

            if (is_string($ruleValue) && $ruleValue !== 'true' && $ruleValue !== '1') {
                // Rules with parameters
                $parameters = array_filter(array_map('trim', explode(',', $ruleValue)));
            }

            $validationRules[] = [
                'name' => $ruleName,
                'parameters' => $parameters,
            ];
        }

        return $validationRules;
    }

    /**
     * Build validation form components based on field type
     */
    protected function buildValidationComponents(string $fieldType, Get $get): array
    {
        $fieldTypeManager = app(FieldTypeManager::class);
        $components = [];

        // Core validation rules
        $components[] = Toggle::make('validation.required')
            ->label(__('filaforms::admin.validation.required.label'))
            ->helperText(__('filaforms::admin.validation.required.help'))
            ->reactive();

        $components[] = Toggle::make('validation.unique')
            ->label(__('filaforms::admin.validation.unique.label'))
            ->helperText(__('filaforms::admin.validation.unique.help'))
            ->reactive();

        // Text length validation for string/text data types
        if ($fieldTypeManager->supportsTextValidation($fieldType)) {
            $components[] = TextInput::make('validation.min')
                ->label(__('filaforms::admin.validation.min_length.label'))
                ->helperText(__('filaforms::admin.validation.min_length.help'))
                ->numeric()
                ->minValue(0)
                ->placeholder(__('filaforms::admin.validation.min_length.placeholder'))
                ->reactive();

            $components[] = TextInput::make('validation.max')
                ->label(__('filaforms::admin.validation.max_length.label'))
                ->helperText(__('filaforms::admin.validation.max_length.help'))
                ->numeric()
                ->minValue(1)
                ->placeholder(__('filaforms::admin.validation.max_length.placeholder'))
                ->reactive();
        }

        // Number range validation for numeric/float data types
        if ($fieldTypeManager->supportsNumericValidation($fieldType)) {
            $components[] = TextInput::make('validation.min')
                ->label(__('filaforms::admin.validation.min_value.label'))
                ->helperText(__('filaforms::admin.validation.min_value.help'))
                ->numeric()
                ->placeholder(__('filaforms::admin.validation.min_value.placeholder'))
                ->reactive();

            $components[] = TextInput::make('validation.max')
                ->label(__('filaforms::admin.validation.max_value.label'))
                ->helperText(__('filaforms::admin.validation.max_value.help'))
                ->numeric()
                ->placeholder(__('filaforms::admin.validation.max_value.placeholder'))
                ->reactive();
        }

        if ($fieldType === 'url') {
            $components[] = Toggle::make('validation.url')
                ->label(__('filaforms::admin.validation.url_format.label'))
                ->helperText(__('filaforms::admin.validation.url_format.help'))
                ->default(true)
                ->reactive();
        }

        return $components;
    }

    public static function make(): static
    {
        return app(static::class);
    }
}
