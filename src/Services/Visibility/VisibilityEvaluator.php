<?php

declare(strict_types=1);

namespace FilaForms\Core\Services\Visibility;

use FilaForms\Core\Data\Fields\FieldTypeData;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Visibility\VisibilityConditionData;
use FilaForms\Core\Data\Visibility\VisibilityData;
use FilaForms\Core\Enums\VisibilityLogic;
use FilaForms\Core\Enums\VisibilityMode;
use FilaForms\Core\Enums\VisibilityOperator;
use FilaForms\Core\Services\FieldTypeManager;
use Illuminate\Support\Collection;
use Spatie\LaravelData\DataCollection;

/**
 * Visibility Evaluator Service - Single Source of Truth for FilaForms
 *
 * This service contains the pure logic for visibility evaluation that is used
 * by both backend (PHP) and frontend (JavaScript) implementations.
 *
 * Adapted from Custom Fields CoreVisibilityLogicService to work with FormFieldData.
 */
final readonly class VisibilityEvaluator
{
    public function __construct(
        private FieldTypeManager $fieldTypeManager,
    ) {}

    /**
     * Extract visibility data from a form field.
     */
    public function getVisibilityData(FormFieldData $field): ?VisibilityData
    {
        return $field->visibility;
    }

    /**
     * Determine if a field has visibility conditions.
     */
    public function hasVisibilityConditions(FormFieldData $field): bool
    {
        $visibility = $this->getVisibilityData($field);

        return $visibility?->requiresConditions() ?? false;
    }

    /**
     * Get dependent field codes for a given field.
     *
     * @return array<string>
     */
    public function getDependentFields(FormFieldData $field): array
    {
        $visibility = $this->getVisibilityData($field);

        return $visibility?->getDependentFields() ?? [];
    }

    /**
     * Evaluate whether a field should be visible based on field values.
     *
     * @param  array<string, mixed>  $fieldValues
     */
    public function evaluateVisibility(FormFieldData $field, array $fieldValues): bool
    {
        $visibility = $this->getVisibilityData($field);

        return $visibility?->evaluate($fieldValues) ?? true;
    }

    /**
     * Evaluate visibility with cascading logic.
     *
     * @param  array<string, mixed>  $fieldValues
     * @param  Collection<int, FormFieldData>  $allFields
     */
    public function evaluateVisibilityWithCascading(FormFieldData $field, array $fieldValues, Collection $allFields): bool
    {
        if (! $this->evaluateVisibility($field, $fieldValues)) {
            return false;
        }

        if (! $this->hasVisibilityConditions($field)) {
            return true;
        }

        $dependentFields = $this->getDependentFields($field);

        foreach ($dependentFields as $dependentFieldCode) {
            $parentField = $allFields->firstWhere('code', $dependentFieldCode);

            if (! $parentField) {
                continue;
            }

            if (! $this->evaluateVisibilityWithCascading($parentField, $fieldValues, $allFields)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get visibility mode for a field.
     */
    public function getVisibilityMode(FormFieldData $field): VisibilityMode
    {
        $visibility = $this->getVisibilityData($field);

        return $visibility->mode ?? VisibilityMode::ALWAYS_VISIBLE;
    }

    /**
     * Get visibility logic for a field.
     */
    public function getVisibilityLogic(FormFieldData $field): VisibilityLogic
    {
        $visibility = $this->getVisibilityData($field);

        return $visibility->logic ?? VisibilityLogic::ALL;
    }

    /**
     * Get visibility conditions for a field.
     *
     * @return array<VisibilityConditionData>
     */
    public function getVisibilityConditions(FormFieldData $field): array
    {
        $visibility = $this->getVisibilityData($field);

        if (! $visibility instanceof VisibilityData || ! $visibility->conditions instanceof DataCollection) {
            return [];
        }

        return $visibility->conditions->all();
    }

    /**
     * Check if field should always save regardless of visibility.
     */
    public function shouldAlwaysSave(FormFieldData $field): bool
    {
        $visibility = $this->getVisibilityData($field);

        return $visibility->alwaysSave ?? false;
    }

    /**
     * Calculate field dependencies for all fields.
     *
     * @param  Collection<int, FormFieldData>  $allFields
     * @return array<string, array<string>>
     */
    public function calculateDependencies(Collection $allFields): array
    {
        $dependencies = [];

        foreach ($allFields as $field) {
            $dependentFieldCodes = $this->getDependentFields($field);

            foreach ($dependentFieldCodes as $dependentCode) {
                if ($allFields->firstWhere('code', $dependentCode)) {
                    if (! isset($dependencies[$dependentCode])) {
                        $dependencies[$dependentCode] = [];
                    }

                    $dependencies[$dependentCode][] = $field->code;
                }
            }
        }

        return $dependencies;
    }

    /**
     * Validate that operator is compatible with field type.
     */
    public function isOperatorCompatible(VisibilityOperator $operator, FormFieldData $field): bool
    {
        $typeData = $this->fieldTypeManager->get($field->type);

        if (! $typeData instanceof FieldTypeData) {
            return false;
        }

        $compatibleOperators = $typeData->dataType->getCompatibleOperators();

        return in_array($operator, $compatibleOperators, true);
    }

    /**
     * Check if field is a choice field (single or multi choice).
     */
    public function isChoiceField(FormFieldData $field): bool
    {
        $typeData = $this->fieldTypeManager->get($field->type);

        return $typeData?->dataType->isChoiceField() ?? false;
    }

    /**
     * Check if field is a multi-choice field.
     */
    public function isMultiChoiceField(FormFieldData $field): bool
    {
        $typeData = $this->fieldTypeManager->get($field->type);

        return $typeData?->dataType->isMultiChoiceField() ?? false;
    }

    /**
     * Get metadata for a field needed for visibility evaluation.
     *
     * @return array<string, mixed>
     */
    public function getFieldMetadata(FormFieldData $field): array
    {
        $typeData = $this->fieldTypeManager->get($field->type);

        if (! $typeData instanceof FieldTypeData) {
            return [
                'code' => $field->code,
                'type' => $field->type,
                'category' => 'string',
                'is_optionable' => false,
                'has_multiple_values' => false,
                'compatible_operators' => [],
                'has_visibility_conditions' => false,
                'visibility_mode' => VisibilityMode::ALWAYS_VISIBLE->value,
                'visibility_logic' => VisibilityLogic::ALL->value,
                'visibility_conditions' => [],
                'dependent_fields' => [],
                'always_save' => false,
            ];
        }

        return [
            'code' => $field->code,
            'type' => $field->type,
            'category' => $typeData->dataType->value,
            'is_optionable' => $typeData->dataType->isChoiceField(),
            'has_multiple_values' => $typeData->dataType->isMultiChoiceField(),
            'compatible_operators' => $typeData->dataType->getCompatibleOperators(),
            'has_visibility_conditions' => $this->hasVisibilityConditions($field),
            'visibility_mode' => $this->getVisibilityMode($field)->value,
            'visibility_logic' => $this->getVisibilityLogic($field)->value,
            'visibility_conditions' => $this->getVisibilityConditions($field),
            'dependent_fields' => $this->getDependentFields($field),
            'always_save' => $this->shouldAlwaysSave($field),
        ];
    }

    /**
     * Check if a condition requires the target field to be optionable.
     */
    public function conditionRequiresOptionableField(VisibilityOperator $operator): bool
    {
        return in_array($operator, [
            VisibilityOperator::EQUALS,
            VisibilityOperator::NOT_EQUALS,
            VisibilityOperator::CONTAINS,
            VisibilityOperator::NOT_CONTAINS,
        ], true);
    }

    /**
     * Get the appropriate error message for invalid operator/field combinations.
     */
    public function getOperatorValidationError(VisibilityOperator $operator, FormFieldData $field): ?string
    {
        if (! $this->isOperatorCompatible($operator, $field)) {
            return sprintf("Operator '%s' is not compatible with field type '%s'", $operator->value, $field->type);
        }

        if ($this->conditionRequiresOptionableField($operator) && ! $this->isChoiceField($field)) {
            return sprintf("Operator '%s' can only be used with choice fields (select, radio, etc.)", $operator->value);
        }

        return null;
    }
}
