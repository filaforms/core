<?php

declare(strict_types=1);

namespace FilaForms\Core\Enums;

use Carbon\Carbon;
use Closure;
use Exception;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Numeric;
use InvalidArgumentException;

/**
 * Simplified validation rules for form builder.
 * Contains ~30 essential rules for common form validation scenarios.
 */
enum ValidationRule: string implements HasLabel
{
    // Basic rules
    case REQUIRED = 'required';
    case FILLED = 'filled';
    case PRESENT = 'present';

    // String rules
    case STRING = 'string';
    case ALPHA = 'alpha';
    case ALPHA_DASH = 'alpha_dash';
    case ALPHA_NUM = 'alpha_num';
    case UPPERCASE = 'uppercase';

    // Numeric rules
    case NUMERIC = 'numeric';
    case INTEGER = 'integer';
    case DECIMAL = 'decimal';
    case BETWEEN = 'between';
    case MIN = 'min';
    case MAX = 'max';
    case DIGITS = 'digits';
    case DIGITS_BETWEEN = 'digits_between';

    // Format rules
    case EMAIL = 'email';
    case URL = 'url';
    case UUID = 'uuid';
    case IP = 'ip';
    case JSON = 'json';
    case REGEX = 'regex';
    case NOT_REGEX = 'not_regex';

    // Date rules
    case DATE = 'date';
    case DATE_FORMAT = 'date_format';
    case AFTER = 'after';
    case AFTER_OR_EQUAL = 'after_or_equal';
    case BEFORE = 'before';
    case BEFORE_OR_EQUAL = 'before_or_equal';

    // List rules
    case IN = 'in';
    case NOT_IN = 'not_in';
    case STARTS_WITH = 'starts_with';
    case ENDS_WITH = 'ends_with';

    // File rules
    case FILE = 'file';
    case IMAGE = 'image';
    case MIMES = 'mimes';

    // Boolean
    case BOOLEAN = 'boolean';

    // Array
    case ARRAY = 'array';

    // Confirmation
    case CONFIRMED = 'confirmed';
    case SAME = 'same';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(static fn (self $rule): string => $rule->getLabel(), self::cases())
        );
    }

    /**
     * Get the count of allowed parameters for a given validation rule.
     */
    public function allowedParameterCount(): int
    {
        return match ($this) {
            // Rules with unlimited parameters
            self::IN, self::NOT_IN, self::STARTS_WITH, self::ENDS_WITH, self::MIMES => -1,

            // Rules with exactly two parameters
            self::BETWEEN, self::DECIMAL, self::DIGITS_BETWEEN => 2,

            // Rules with one parameter
            self::MIN, self::MAX, self::DIGITS, self::DATE_FORMAT, self::AFTER, self::AFTER_OR_EQUAL,
            self::BEFORE, self::BEFORE_OR_EQUAL, self::SAME, self::REGEX, self::NOT_REGEX => 1,

            // Default case for any unspecified rules
            default => 0
        };
    }

    /**
     * Check if the validation rule has any parameters.
     */
    public function hasParameter(): bool
    {
        $allowedCount = $this->allowedParameterCount();

        return $allowedCount > 0 || $allowedCount === -1;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::REQUIRED => (string) __('filaforms::enums.validation_rule.labels.required'),
            self::FILLED => (string) __('filaforms::enums.validation_rule.labels.filled'),
            self::PRESENT => (string) __('filaforms::enums.validation_rule.labels.present'),
            self::STRING => (string) __('filaforms::enums.validation_rule.labels.string'),
            self::ALPHA => (string) __('filaforms::enums.validation_rule.labels.alpha'),
            self::ALPHA_DASH => (string) __('filaforms::enums.validation_rule.labels.alpha_dash'),
            self::ALPHA_NUM => (string) __('filaforms::enums.validation_rule.labels.alpha_num'),
            self::UPPERCASE => (string) __('filaforms::enums.validation_rule.labels.uppercase'),
            self::NUMERIC => (string) __('filaforms::enums.validation_rule.labels.numeric'),
            self::INTEGER => (string) __('filaforms::enums.validation_rule.labels.integer'),
            self::DECIMAL => (string) __('filaforms::enums.validation_rule.labels.decimal'),
            self::BETWEEN => (string) __('filaforms::enums.validation_rule.labels.between'),
            self::MIN => (string) __('filaforms::enums.validation_rule.labels.min'),
            self::MAX => (string) __('filaforms::enums.validation_rule.labels.max'),
            self::DIGITS => (string) __('filaforms::enums.validation_rule.labels.digits'),
            self::DIGITS_BETWEEN => (string) __('filaforms::enums.validation_rule.labels.digits_between'),
            self::EMAIL => (string) __('filaforms::enums.validation_rule.labels.email'),
            self::URL => (string) __('filaforms::enums.validation_rule.labels.url'),
            self::UUID => (string) __('filaforms::enums.validation_rule.labels.uuid'),
            self::IP => (string) __('filaforms::enums.validation_rule.labels.ip'),
            self::JSON => (string) __('filaforms::enums.validation_rule.labels.json'),
            self::REGEX => (string) __('filaforms::enums.validation_rule.labels.regex'),
            self::NOT_REGEX => (string) __('filaforms::enums.validation_rule.labels.not_regex'),
            self::DATE => (string) __('filaforms::enums.validation_rule.labels.date'),
            self::DATE_FORMAT => (string) __('filaforms::enums.validation_rule.labels.date_format'),
            self::AFTER => (string) __('filaforms::enums.validation_rule.labels.after'),
            self::AFTER_OR_EQUAL => (string) __('filaforms::enums.validation_rule.labels.after_or_equal'),
            self::BEFORE => (string) __('filaforms::enums.validation_rule.labels.before'),
            self::BEFORE_OR_EQUAL => (string) __('filaforms::enums.validation_rule.labels.before_or_equal'),
            self::IN => (string) __('filaforms::enums.validation_rule.labels.in'),
            self::NOT_IN => (string) __('filaforms::enums.validation_rule.labels.not_in'),
            self::STARTS_WITH => (string) __('filaforms::enums.validation_rule.labels.starts_with'),
            self::ENDS_WITH => (string) __('filaforms::enums.validation_rule.labels.ends_with'),
            self::FILE => (string) __('filaforms::enums.validation_rule.labels.file'),
            self::IMAGE => (string) __('filaforms::enums.validation_rule.labels.image'),
            self::MIMES => (string) __('filaforms::enums.validation_rule.labels.mimes'),
            self::BOOLEAN => (string) __('filaforms::enums.validation_rule.labels.boolean'),
            self::ARRAY => (string) __('filaforms::enums.validation_rule.labels.array'),
            self::CONFIRMED => (string) __('filaforms::enums.validation_rule.labels.confirmed'),
            self::SAME => (string) __('filaforms::enums.validation_rule.labels.same'),
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::REQUIRED => (string) __('filaforms::enums.validation_rule.descriptions.required'),
            self::FILLED => (string) __('filaforms::enums.validation_rule.descriptions.filled'),
            self::PRESENT => (string) __('filaforms::enums.validation_rule.descriptions.present'),
            self::STRING => (string) __('filaforms::enums.validation_rule.descriptions.string'),
            self::ALPHA => (string) __('filaforms::enums.validation_rule.descriptions.alpha'),
            self::ALPHA_DASH => (string) __('filaforms::enums.validation_rule.descriptions.alpha_dash'),
            self::ALPHA_NUM => (string) __('filaforms::enums.validation_rule.descriptions.alpha_num'),
            self::UPPERCASE => (string) __('filaforms::enums.validation_rule.descriptions.uppercase'),
            self::NUMERIC => (string) __('filaforms::enums.validation_rule.descriptions.numeric'),
            self::INTEGER => (string) __('filaforms::enums.validation_rule.descriptions.integer'),
            self::DECIMAL => (string) __('filaforms::enums.validation_rule.descriptions.decimal'),
            self::BETWEEN => (string) __('filaforms::enums.validation_rule.descriptions.between'),
            self::MIN => (string) __('filaforms::enums.validation_rule.descriptions.min'),
            self::MAX => (string) __('filaforms::enums.validation_rule.descriptions.max'),
            self::DIGITS => (string) __('filaforms::enums.validation_rule.descriptions.digits'),
            self::DIGITS_BETWEEN => (string) __('filaforms::enums.validation_rule.descriptions.digits_between'),
            self::EMAIL => (string) __('filaforms::enums.validation_rule.descriptions.email'),
            self::URL => (string) __('filaforms::enums.validation_rule.descriptions.url'),
            self::UUID => (string) __('filaforms::enums.validation_rule.descriptions.uuid'),
            self::IP => (string) __('filaforms::enums.validation_rule.descriptions.ip'),
            self::JSON => (string) __('filaforms::enums.validation_rule.descriptions.json'),
            self::REGEX => (string) __('filaforms::enums.validation_rule.descriptions.regex'),
            self::NOT_REGEX => (string) __('filaforms::enums.validation_rule.descriptions.not_regex'),
            self::DATE => (string) __('filaforms::enums.validation_rule.descriptions.date'),
            self::DATE_FORMAT => (string) __('filaforms::enums.validation_rule.descriptions.date_format'),
            self::AFTER => (string) __('filaforms::enums.validation_rule.descriptions.after'),
            self::AFTER_OR_EQUAL => (string) __('filaforms::enums.validation_rule.descriptions.after_or_equal'),
            self::BEFORE => (string) __('filaforms::enums.validation_rule.descriptions.before'),
            self::BEFORE_OR_EQUAL => (string) __('filaforms::enums.validation_rule.descriptions.before_or_equal'),
            self::IN => (string) __('filaforms::enums.validation_rule.descriptions.in'),
            self::NOT_IN => (string) __('filaforms::enums.validation_rule.descriptions.not_in'),
            self::STARTS_WITH => (string) __('filaforms::enums.validation_rule.descriptions.starts_with'),
            self::ENDS_WITH => (string) __('filaforms::enums.validation_rule.descriptions.ends_with'),
            self::FILE => (string) __('filaforms::enums.validation_rule.descriptions.file'),
            self::IMAGE => (string) __('filaforms::enums.validation_rule.descriptions.image'),
            self::MIMES => (string) __('filaforms::enums.validation_rule.descriptions.mimes'),
            self::BOOLEAN => (string) __('filaforms::enums.validation_rule.descriptions.boolean'),
            self::ARRAY => (string) __('filaforms::enums.validation_rule.descriptions.array'),
            self::CONFIRMED => (string) __('filaforms::enums.validation_rule.descriptions.confirmed'),
            self::SAME => (string) __('filaforms::enums.validation_rule.descriptions.same'),
        };
    }

    /**
     * Check if a rule value is considered empty.
     */
    private static function isEmptyRule(mixed $rule): bool
    {
        return in_array($rule, [null, '', '0'], true);
    }

    public static function hasParameterForRule(?string $rule): bool
    {
        if (self::isEmptyRule($rule)) {
            return false;
        }

        return self::tryFrom($rule)?->hasParameter() ?? false;
    }

    public static function getAllowedParametersCountForRule(?string $rule): int
    {
        if (self::isEmptyRule($rule)) {
            return 0;
        }

        $allowedCount = self::tryFrom($rule)?->allowedParameterCount();

        return $allowedCount === -1 ? 30 : $allowedCount ?? 0;
    }

    public static function getDescriptionForRule(?string $rule): string
    {
        if (self::isEmptyRule($rule)) {
            return (string) __('filaforms::enums.validation_rule.prompts.select_rule');
        }

        return self::tryFrom($rule)?->getDescription() ?? (string) __('filaforms::enums.validation_rule.prompts.select_rule');
    }

    /**
     * Get the validation rules for a parameter of this validation rule.
     *
     * @param  int  $parameterIndex  The index of the parameter (0-based)
     * @return list<Closure|Numeric|string> The validation rules for the parameter
     */
    public function getParameterValidationRule(int $parameterIndex = 0): array
    {
        return match ($this) {
            // Numeric rules
            self::MIN, self::MAX => ['required', Rule::numeric()->min(PHP_INT_MIN)->max(PHP_INT_MAX)],
            self::DIGITS => ['required', 'integer', 'min:1'],

            // Between rules
            self::BETWEEN => match ($parameterIndex) {
                0, 1 => ['required', Rule::numeric()->min(PHP_INT_MIN)->max(PHP_INT_MAX)],
                default => ['required'],
            },
            self::DIGITS_BETWEEN => match ($parameterIndex) {
                0, 1 => ['required', Rule::numeric()->integer()->min(PHP_INT_MIN)->max(PHP_INT_MAX)],
                default => ['required'],
            },
            self::DECIMAL => match ($parameterIndex) {
                0 => ['nullable', 'integer', 'min:0'],
                1 => ['nullable', Rule::numeric()->integer()->min(PHP_INT_MIN)->max(PHP_INT_MAX)],
                default => ['required'],
            },

            // Date rules
            self::DATE_FORMAT, self::SAME, self::MIMES => ['required', 'string'],
            self::AFTER, self::AFTER_OR_EQUAL, self::BEFORE, self::BEFORE_OR_EQUAL => [
                'required',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! in_array($value, ['today', 'tomorrow', 'yesterday'], true) && Carbon::hasFormat($value, 'Y-m-d') === false) {
                        $fail((string) __('filaforms::enums.validation_rule.errors.invalid_date_format'));
                    }
                },
            ],

            // List-based rules
            self::IN, self::NOT_IN, self::STARTS_WITH, self::ENDS_WITH => [
                'required', 'string', 'min:1',
            ],

            // Regex rules
            self::REGEX, self::NOT_REGEX => [
                'required', 'string',
                function (string $attribute, string $value, Closure $fail): void {
                    try {
                        preg_match('/'.$value.'/', 'test');
                    } catch (Exception) {
                        $fail((string) __('filaforms::enums.validation_rule.errors.invalid_regex_pattern'));
                    }
                },
            ],

            // Default for all other rules
            default => ['required', 'string', 'max:255'],
        };
    }

    /**
     * Get the help text for a specific parameter of this validation rule.
     *
     * @param  int  $parameterIndex  The index of the parameter (0-based)
     * @return string The help text for the parameter
     */
    public function getParameterHelpText(int $parameterIndex = 0): string
    {
        if ($this->allowedParameterCount() === 2 && $parameterIndex > 1) {
            throw new InvalidArgumentException((string) __('filaforms::enums.validation_rule.exceptions.exactly_two_parameters'));
        }

        return match ($this) {
            self::MIN => (string) __('filaforms::enums.validation_rule.parameter_help.min'),
            self::MAX => (string) __('filaforms::enums.validation_rule.parameter_help.max'),
            self::BETWEEN => match ($parameterIndex) {
                0 => (string) __('filaforms::enums.validation_rule.parameter_help.min'),
                1 => (string) __('filaforms::enums.validation_rule.parameter_help.max'),
                default => throw new InvalidArgumentException((string) __('filaforms::enums.validation_rule.exceptions.between_exactly_two_parameters')),
            },
            self::DIGITS => (string) __('filaforms::enums.validation_rule.parameter_help.digits'),
            self::DIGITS_BETWEEN => match ($parameterIndex) {
                0 => (string) __('filaforms::enums.validation_rule.parameter_help.digits_between_min'),
                1 => (string) __('filaforms::enums.validation_rule.parameter_help.digits_between_max'),
                default => throw new InvalidArgumentException((string) __('filaforms::enums.validation_rule.exceptions.digits_between_exactly_two_parameters')),
            },
            self::DECIMAL => match ($parameterIndex) {
                0 => (string) __('filaforms::enums.validation_rule.parameter_help.decimal_min_places'),
                1 => (string) __('filaforms::enums.validation_rule.parameter_help.decimal_max_places'),
                default => throw new InvalidArgumentException((string) __('filaforms::enums.validation_rule.exceptions.decimal_exactly_two_parameters')),
            },
            self::DATE_FORMAT => (string) __('filaforms::enums.validation_rule.parameter_help.date_format'),
            self::AFTER, self::AFTER_OR_EQUAL, self::BEFORE, self::BEFORE_OR_EQUAL => (string) __('filaforms::enums.validation_rule.parameter_help.date_comparison'),
            self::IN, self::NOT_IN => (string) __('filaforms::enums.validation_rule.parameter_help.in_list'),
            self::STARTS_WITH, self::ENDS_WITH => (string) __('filaforms::enums.validation_rule.parameter_help.default'),
            self::MIMES => (string) __('filaforms::enums.validation_rule.parameter_help.mimes'),
            self::REGEX, self::NOT_REGEX => (string) __('filaforms::enums.validation_rule.parameter_help.regex'),
            self::SAME => (string) __('filaforms::enums.validation_rule.parameter_help.same'),
            default => (string) __('filaforms::enums.validation_rule.parameter_help.default'),
        };
    }

    /**
     * Get the validation rules for a parameter of a specific validation rule.
     *
     * @param  string|null  $rule  The validation rule
     * @param  int  $parameterIndex  The index of the parameter (0-based)
     * @return array<int, string> The validation rules for the parameter
     */
    public static function getParameterValidationRuleFor(?string $rule, int $parameterIndex = 0): array
    {
        if (self::isEmptyRule($rule)) {
            return ['required', 'string', 'max:255'];
        }

        $ruleEnum = self::tryFrom($rule);

        if ($ruleEnum && $ruleEnum->allowedParameterCount() === 2) {
            if ($parameterIndex > 1) {
                throw new InvalidArgumentException((string) __('filaforms::enums.validation_rule.exceptions.exactly_two_parameters'));
            }

            return $ruleEnum->getParameterValidationRule($parameterIndex);
        }

        return $ruleEnum?->getParameterValidationRule($parameterIndex) ?? ['required', 'string', 'max:255'];
    }

    /**
     * Get the help text for a specific parameter of a validation rule.
     *
     * @param  string|null  $rule  The validation rule
     * @param  int  $parameterIndex  The index of the parameter (0-based)
     * @return string The help text for the parameter
     */
    public static function getParameterHelpTextFor(?string $rule, int $parameterIndex = 0): string
    {
        if (self::isEmptyRule($rule)) {
            return (string) __('filaforms::enums.validation_rule.parameter_help.default');
        }

        return self::tryFrom($rule)?->getParameterHelpText($parameterIndex) ?? (string) __('filaforms::enums.validation_rule.parameter_help.default');
    }

    /**
     * Normalize a parameter value based on the validation rule type.
     *
     * @param  string|null  $rule  The validation rule
     * @param  string  $value  The parameter value to normalize
     * @param  int  $parameterIndex  The index of the parameter (0-based)
     * @return string The normalized parameter value
     */
    public static function normalizeParameterValue(?string $rule, string $value, int $parameterIndex = 0): string
    {
        if (self::isEmptyRule($rule)) {
            return $value;
        }

        $enum = self::tryFrom($rule);

        if (! $enum instanceof self) {
            return $value;
        }

        if ($enum->allowedParameterCount() === 2 && $parameterIndex > 1) {
            throw new InvalidArgumentException((string) __('filaforms::enums.validation_rule.exceptions.exactly_two_parameters'));
        }

        return match ($enum) {
            // Numeric rules
            self::MIN, self::MAX, self::DIGITS, self::BETWEEN => is_numeric($value) ? (string) floatval($value) : $value,

            // Between rules need special handling
            self::DIGITS_BETWEEN, self::DECIMAL => is_numeric($value) ? (string) intval($value) : $value,

            // Date rules
            self::AFTER, self::AFTER_OR_EQUAL, self::BEFORE, self::BEFORE_OR_EQUAL => in_array($value, ['today', 'tomorrow', 'yesterday'], true) ? $value :
                (Carbon::hasFormat($value, 'Y-m-d') ? Carbon::parse($value)->format('Y-m-d') : $value),

            // List-based rules
            self::IN, self::NOT_IN, self::STARTS_WITH, self::ENDS_WITH => trim($value),

            // Default
            default => $value,
        };
    }

    /**
     * Get the label for a given validation rule.
     *
     * @param  string  $rule  The validation rule.
     * @param  array<string, string>  $parameters  The parameters to be passed to the validation rule.
     * @return string The label for the given validation rule.
     */
    public static function getLabelForRule(string $rule, array $parameters = []): string
    {
        if (self::isEmptyRule($rule)) {
            return '';
        }

        $enum = self::tryFrom($rule);

        if (! $enum instanceof ValidationRule) {
            return '';
        }

        $label = $enum->getLabel();
        if ($parameters !== []) {
            $values = implode(', ', array_column($parameters, 'value'));
            $label .= ' ('.$values.')';
        }

        return $label;
    }
}
