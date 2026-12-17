<?php

declare(strict_types=1);

namespace FilaForms\Core\Services\Visibility;

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Visibility\VisibilityConditionData;
use FilaForms\Core\Enums\VisibilityLogic;
use FilaForms\Core\Enums\VisibilityMode;
use FilaForms\Core\Enums\VisibilityOperator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Alpine Visibility Generator Service
 *
 * Generates JavaScript expressions for Filament's visibleJs using the VisibilityEvaluator.
 * This ensures that frontend visibility logic is identical to backend logic.
 *
 * Adapted from Custom Fields FrontendVisibilityService to work with FormFieldData.
 */
final readonly class AlpineVisibilityGenerator
{
    public function __construct(
        private VisibilityEvaluator $evaluator,
    ) {}

    /**
     * Build visibility expression for a field.
     * This is the main method that generates visibleJs expressions.
     *
     * @param  Collection<int, FormFieldData>|null  $allFields
     */
    public function buildVisibilityExpression(
        FormFieldData $field,
        ?Collection $allFields,
        string $fieldPrefix = ''
    ): ?string {
        if (
            ! $this->evaluator->hasVisibilityConditions($field) ||
            ! $allFields instanceof Collection
        ) {
            return null;
        }

        $conditions = collect([
            $this->buildParentConditions($field, $allFields, $fieldPrefix),
            $this->buildFieldConditions($field, $allFields, $fieldPrefix),
        ])
            ->filter()
            ->map(fn (string $condition): string => sprintf('(%s)', $condition));

        return $conditions->isNotEmpty() ? $conditions->implode(' && ') : null;
    }

    /**
     * Build field conditions using core visibility logic.
     *
     * @param  Collection<int, FormFieldData>  $allFields
     */
    private function buildFieldConditions(
        FormFieldData $field,
        Collection $allFields,
        string $fieldPrefix
    ): ?string {
        $conditions = $this->evaluator->getVisibilityConditions($field);

        if ($conditions === []) {
            return null;
        }

        $mode = $this->evaluator->getVisibilityMode($field);
        $logic = $this->evaluator->getVisibilityLogic($field);

        // Conditions whose target field no longer exists (e.g., the parent
        // field was deleted) must NOT be silently dropped — that previously
        // made the field unconditionally visible on the public form even
        // though the PHP evaluator and the builder preview both hid it. Emit
        // a literal `false` for dangling slots so the boolean combination
        // produces the conservative outcome (AND -> hide; OR -> only show if
        // another valid condition still passes).
        $jsConditions = collect($conditions)
            ->map(function (VisibilityConditionData $condition) use ($allFields, $mode, $fieldPrefix): ?string {
                if (! $allFields->contains('code', $condition->field_code)) {
                    return 'false';
                }

                return $this->buildCondition($condition, $mode, $allFields, $fieldPrefix);
            })
            ->filter()
            ->values();

        if ($jsConditions->isEmpty()) {
            return null;
        }

        $operator = $logic === VisibilityLogic::ALL ? ' && ' : ' || ';

        return $jsConditions->implode($operator);
    }

    /**
     * Build parent conditions for cascading visibility.
     *
     * @param  Collection<int, FormFieldData>  $allFields
     */
    private function buildParentConditions(
        FormFieldData $field,
        Collection $allFields,
        string $fieldPrefix
    ): ?string {
        $dependentFields = $this->evaluator->getDependentFields($field);

        if ($dependentFields === []) {
            return null;
        }

        $parentConditions = collect($dependentFields)
            ->map(fn (string $code): ?FormFieldData => $allFields->firstWhere('code', $code))
            ->filter()
            ->filter(
                fn (FormFieldData $parentField): bool => $this->evaluator->hasVisibilityConditions(
                    $parentField
                )
            )
            ->map(
                fn (FormFieldData $parentField): ?string => $this->buildFieldConditions(
                    $parentField,
                    $allFields,
                    $fieldPrefix
                )
            )
            ->filter();

        return $parentConditions->isNotEmpty()
            ? $parentConditions->implode(' && ')
            : null;
    }

    /**
     * Build a single condition using core logic rules.
     *
     * @param  Collection<int, FormFieldData>  $allFields
     */
    private function buildCondition(
        VisibilityConditionData $condition,
        VisibilityMode $mode,
        Collection $allFields,
        string $fieldPrefix
    ): ?string {

        $targetField = $allFields->firstWhere('code', $condition->field_code);
        $fieldAccessor = $fieldPrefix !== '' ? sprintf('%s.%s', $fieldPrefix, $condition->field_code) : $condition->field_code;
        $fieldValue = sprintf("\$get('%s')", $fieldAccessor);

        $expression = $this->buildOperatorExpression(
            $condition->operator,
            $fieldValue,
            $condition->value,
            $targetField
        );

        if (in_array($expression, [null, '', '0'], true)) {
            return null;
        }

        // Apply mode logic
        return $mode === VisibilityMode::SHOW_WHEN ? $expression : sprintf('!(%s)', $expression);
    }

    /**
     * Build operator expression using the same logic as backend evaluation.
     */
    private function buildOperatorExpression(
        VisibilityOperator $operator,
        string $fieldValue,
        mixed $value,
        ?FormFieldData $targetField
    ): ?string {
        // Validate operator compatibility
        if (
            $targetField instanceof FormFieldData &&
            ! $this->evaluator->isOperatorCompatible($operator, $targetField)
        ) {
            return null;
        }

        return match ($operator) {
            VisibilityOperator::EQUALS => $this->buildEqualsExpression(
                $fieldValue,
                $value,
                $targetField
            ),
            VisibilityOperator::NOT_EQUALS => $this->buildNotEqualsExpression(
                $fieldValue,
                $value,
                $targetField
            ),
            VisibilityOperator::CONTAINS => $this->buildContainsExpression(
                $fieldValue,
                $value,
                $targetField
            ),
            VisibilityOperator::NOT_CONTAINS => transform(
                $this->buildContainsExpression(
                    $fieldValue,
                    $value,
                    $targetField
                ),
                fn (?string $expr): string => sprintf('!(%s)', $expr)
            ),
            VisibilityOperator::GREATER_THAN => $this->buildNumericComparison(
                $fieldValue,
                $value,
                '>'
            ),
            VisibilityOperator::LESS_THAN => $this->buildNumericComparison(
                $fieldValue,
                $value,
                '<'
            ),
            VisibilityOperator::IS_EMPTY => $this->buildEmptyExpression(
                $fieldValue,
                true
            ),
            VisibilityOperator::IS_NOT_EMPTY => $this->buildEmptyExpression(
                $fieldValue,
                false
            ),
        };
    }

    /**
     * Build equals expression with optionable field support.
     */
    private function buildEqualsExpression(
        string $fieldValue,
        mixed $value,
        ?FormFieldData $targetField
    ): string {
        return when(
            $targetField instanceof FormFieldData && $this->evaluator->isChoiceField($targetField),
            fn (): string => $this->buildOptionExpression(
                $fieldValue,
                $value,
                $targetField,
                'equals'
            ),
            fn (): string => $this->buildStandardEqualsExpression(
                $fieldValue,
                $value
            )
        );
    }

    /**
     * Build not equals expression.
     */
    private function buildNotEqualsExpression(
        string $fieldValue,
        mixed $value,
        ?FormFieldData $targetField
    ): string {
        return when(
            $targetField instanceof FormFieldData && $this->evaluator->isChoiceField($targetField),
            fn (): string => $this->buildOptionExpression(
                $fieldValue,
                $value,
                $targetField,
                'not_equals'
            ),
            fn (): string => $this->buildStandardNotEqualsExpression(
                $fieldValue,
                $value
            )
        );
    }

    /**
     * Build standard equals expression for non-optionable fields.
     */
    private function buildStandardEqualsExpression(
        string $fieldValue,
        mixed $value
    ): string {
        $jsValue = $this->formatJsValue($value);

        if (is_array($value)) {
            return "(() => {
                const fieldVal = {$fieldValue};
                const compareVal = {$jsValue};
                if (!Array.isArray(fieldVal) || !Array.isArray(compareVal)) return false;
                return JSON.stringify(fieldVal.sort()) === JSON.stringify(compareVal.sort());
            })()";
        }

        return "(() => {
            const fieldVal = {$fieldValue};
            const compareVal = {$jsValue};

            if (typeof fieldVal === typeof compareVal) {
                return fieldVal === compareVal;
            }

            if ((fieldVal === null || fieldVal === undefined) && (compareVal === null || compareVal === undefined)) {
                return true;
            }

            if (typeof fieldVal === 'number' && typeof compareVal === 'string' && !isNaN(parseFloat(compareVal))) {
                return fieldVal === parseFloat(compareVal);
            }

            if (typeof fieldVal === 'string' && typeof compareVal === 'number' && !isNaN(parseFloat(fieldVal))) {
                return parseFloat(fieldVal) === compareVal;
            }

            return String(fieldVal) === String(compareVal);
        })()";
    }

    /**
     * Build standard not equals expression.
     */
    private function buildStandardNotEqualsExpression(
        string $fieldValue,
        mixed $value
    ): string {
        $equalsExpression = $this->buildStandardEqualsExpression(
            $fieldValue,
            $value
        );

        return sprintf('!(%s)', $equalsExpression);
    }

    /**
     * Build option expression for optionable fields.
     */
    private function buildOptionExpression(
        string $fieldValue,
        mixed $value,
        FormFieldData $targetField,
        string $operator
    ): string {
        $resolvedValue = $this->resolveOptionValue($value, $targetField);
        $jsValue = $this->formatJsValue($resolvedValue);

        $condition = $this->evaluator->isMultiChoiceField($targetField)
            ? $this->buildMultiValueOptionCondition(
                $fieldValue,
                $resolvedValue,
                $jsValue
            )
            : $this->buildSingleValueOptionCondition($fieldValue, $jsValue);

        return Str::is('not_equals', $operator)
            ? sprintf('!(%s)', $condition)
            : $condition;
    }

    /**
     * Build multi-value option condition.
     */
    private function buildMultiValueOptionCondition(
        string $fieldValue,
        mixed $resolvedValue,
        string $jsValue
    ): string {
        return is_array($resolvedValue)
            ? "(() => {
                const fieldVal = Array.isArray({$fieldValue}) ? {$fieldValue} : [];
                const conditionVal = {$jsValue};
                return conditionVal.some(id => fieldVal.includes(id));
            })()"
            : "(() => {
                const fieldVal = Array.isArray({$fieldValue}) ? {$fieldValue} : [];
                return fieldVal.includes({$jsValue});
            })()";
    }

    /**
     * Build single value option condition.
     */
    private function buildSingleValueOptionCondition(
        string $fieldValue,
        string $jsValue
    ): string {
        return "(() => {
            const fieldVal = {$fieldValue};
            const conditionVal = {$jsValue};

            if (fieldVal === null || fieldVal === undefined || fieldVal === '') {
                return conditionVal === null || conditionVal === undefined || conditionVal === '';
            }

            if (typeof fieldVal === 'number' && typeof conditionVal === 'number') {
                return fieldVal === conditionVal;
            }

            if (typeof fieldVal === 'boolean' && typeof conditionVal === 'boolean') {
                return fieldVal === conditionVal;
            }

            return String(fieldVal) === String(conditionVal);
        })()";
    }

    /**
     * Resolve option value using the same logic as backend.
     */
    private function resolveOptionValue(
        mixed $value,
        FormFieldData $targetField
    ): mixed {
        return match (true) {
            blank($value) => $value,
            is_array($value) => $this->resolveArrayOptionValue(
                $value,
                $targetField
            ),
            default => $this->convertOptionValue($value, $targetField),
        };
    }

    /**
     * Resolve array option value.
     *
     * @param  array<mixed>  $value
     */
    private function resolveArrayOptionValue(
        array $value,
        FormFieldData $targetField
    ): mixed {
        return $this->evaluator->isMultiChoiceField($targetField)
            ? collect($value)
                ->map(
                    fn (mixed $v): mixed => $this->convertOptionValue($v, $targetField)
                )
                ->all()
            : $this->convertOptionValue(head($value), $targetField);
    }

    /**
     * Convert option value to proper format.
     */
    private function convertOptionValue(
        mixed $value,
        FormFieldData $targetField
    ): mixed {
        if (blank($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            if (is_float($value)) {
                return $value;
            }

            if (str_contains((string) $value, '.')) {
                return (float) $value;
            }

            return (int) $value;
        }

        return rescue(function () use ($value, $targetField) {
            if (is_string($value) && $targetField->options->count() > 0) {
                $options = $targetField->options->toCollection();

                $match = $options->first(
                    fn (FormFieldOptionData $opt): bool => Str::lower(trim($opt->getLabel())) ===
                        Str::lower(trim($value))
                );

                return $match instanceof FormFieldOptionData ? $match->value : $value;
            }

            return $value;
        }, $value);
    }

    /**
     * Build contains expression.
     */
    private function buildContainsExpression(
        string $fieldValue,
        mixed $value,
        ?FormFieldData $targetField
    ): string {
        $resolvedValue = $targetField instanceof FormFieldData ? $this->resolveOptionValue($value, $targetField) : $value;
        $jsValue = $this->formatJsValue($resolvedValue);

        return "(() => {
            const fieldVal = {$fieldValue};
            const searchVal = {$jsValue};
            return Array.isArray(fieldVal)
                ? fieldVal.some(item => String(item).toLowerCase().includes(String(searchVal).toLowerCase()))
                : String(fieldVal || '').toLowerCase().includes(String(searchVal).toLowerCase());
        })()";
    }

    /**
     * Build numeric comparison expression.
     */
    private function buildNumericComparison(
        string $fieldValue,
        mixed $value,
        string $operator
    ): string {
        return "(() => {
            const fieldVal = parseFloat({$fieldValue});
            const compareVal = parseFloat({$this->formatJsValue($value)});
            return !isNaN(fieldVal) && !isNaN(compareVal) && fieldVal {$operator} compareVal;
        })()";
    }

    /**
     * Build empty expression.
     */
    private function buildEmptyExpression(
        string $fieldValue,
        bool $isEmpty
    ): string {
        $condition = "(() => {
            const val = {$fieldValue};
            return val === null || val === undefined || val === '' || (Array.isArray(val) && val.length === 0);
        })()";

        return $isEmpty ? $condition : sprintf('!(%s)', $condition);
    }

    /**
     * Format JavaScript value.
     */
    private function formatJsValue(mixed $value): string
    {
        return match (true) {
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            $value === 'true' => 'true',
            $value === 'false' => 'false',
            is_string($value) => "'".addslashes($value)."'",
            is_int($value) => (string) $value,
            is_float($value) => number_format($value, 10, '.', ''),
            is_numeric($value) => str_contains($value, '.')
                ? number_format((float) $value, 10, '.', '')
                : (string) ((int) $value),
            is_array($value) => collect($value)
                ->map(fn (mixed $item): string => $this->formatJsValue($item))
                ->pipe(
                    fn (Collection $collection): string => '['.
                        $collection->implode(', ').
                        ']'
                ),
            default => "'".addslashes((string) $value)."'",
        };
    }

    /**
     * Export visibility logic to JavaScript format for complex integrations.
     *
     * @param  Collection<int, FormFieldData>  $fields
     * @return array<string, mixed>
     */
    public function exportVisibilityLogicToJs(Collection $fields): array
    {
        $dependencies = $this->evaluator->calculateDependencies($fields);
        $fieldMetadata = [];

        foreach ($fields as $field) {
            $fieldMetadata[$field->code] = $this->evaluator->getFieldMetadata(
                $field
            );
        }

        return [
            'fields' => $fieldMetadata,
            'dependencies' => $dependencies,
        ];
    }
}
