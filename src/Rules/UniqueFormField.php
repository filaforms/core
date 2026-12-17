<?php

declare(strict_types=1);

namespace FilaForms\Core\Rules;

use Closure;
use Exception;
use FilaForms\Core\FilaForms;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Custom validation rule to ensure form field values are unique across all submissions
 */
readonly class UniqueFormField implements ValidationRule
{
    public function __construct(
        private string $fieldCode,
        private int|string $formId,
        private int|string|null $excludeSubmissionId = null
    ) {}

    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return; // Skip validation for empty values
        }

        try {
            // Use Laravel 12's database-agnostic JSON query syntax
            // Data structure: {"custom_fields":{"email":"value"}}
            $submissionModel = FilaForms::submissionModel();
            $query = $submissionModel::query()
                ->where('form_id', $this->formId)
                ->where('data->custom_fields->'.$this->fieldCode, $value);

            if ($this->excludeSubmissionId !== 0 && ($this->excludeSubmissionId !== '' && $this->excludeSubmissionId !== '0')) {
                $query->where('id', '!=', $this->excludeSubmissionId);
            }

            if ($query->exists()) {
                $fail((string) __('filaforms::public.form.validation.unique'));
            }
        } catch (Exception $exception) {
            // Don't fail validation on database errors - let it pass
        }
    }

    /**
     * Create a unique validation rule for a specific form field
     */
    public static function make(string $fieldCode, int|string $formId, int|string|null $excludeSubmissionId = null): self
    {
        return new self($fieldCode, $formId, $excludeSubmissionId);
    }
}
