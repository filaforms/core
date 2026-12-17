<?php

declare(strict_types=1);

namespace FilaForms\Core\Data\Fields;

use DateTime;
use FilaForms\Core\Data\Visibility\VisibilityData;
use FilaForms\Core\Services\FieldTypeManager;
use Illuminate\Validation\Validator;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class FormFieldData extends Data
{
    private const SINGLE_VALUE_OPTION_TYPES = ['select', 'radio', 'toggle-buttons'];

    private const OPTION_BASED_TYPES = ['select', 'multi-select', 'radio', 'checkbox-list', 'toggle-buttons'];

    private const BOOLEAN_TYPES = ['checkbox', 'toggle'];

    public function __construct(
        #[Required, StringType, Max(26)]
        public string $id,
        #[Required, StringType, Max(100)]
        public string $code,
        #[Required, StringType]
        public string $type,
        #[Required, StringType, Max(255)]
        public string $label,
        #[StringType, Max(1000)]
        public ?string $description,
        #[StringType, Max(255)]
        public ?string $placeholder,

        /** @var DataCollection<int, ValidationRuleData> */
        #[DataCollectionOf(ValidationRuleData::class)]
        public DataCollection $validationRules,

        /** @var FormFieldSettingsData */
        public FormFieldSettingsData $settings,

        public ?VisibilityData $visibility = null,
        #[StringType]
        public string $width = '100',
        #[Min(0)]
        public int $sortOrder = 0,
        public bool $active = true,

        /** @var DataCollection<int, FormFieldOptionData> */
        #[DataCollectionOf(FormFieldOptionData::class)]
        public DataCollection $options = new DataCollection(FormFieldOptionData::class, []),

        /** @var array<int, string>|null */
        public ?array $default = null,
    ) {}

    public static function rules(ValidationContext $context): array
    {
        return [
            'default' => ['nullable', 'array'],
            'default.*' => ['string'],
        ];
    }

    public static function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $payload = $v->getData();
            $default = $payload['default'] ?? null;
            $type = $payload['type'] ?? null;

            if ($default === null || $default === []) {
                return;
            }

            $first = $default[0] ?? null;

            if (in_array($type, self::SINGLE_VALUE_OPTION_TYPES, true) && count($default) !== 1) {
                $v->errors()->add('default', (string) __('filaforms::admin.field_form.default_value.validation.single_required', ['type' => $type]));
            }

            if (in_array($type, self::OPTION_BASED_TYPES, true)) {
                $optionValues = collect($payload['options'] ?? [])->pluck('value')->all();
                foreach ($default as $value) {
                    if (! in_array($value, $optionValues, true)) {
                        $v->errors()->add('default', (string) __('filaforms::admin.field_form.default_value.validation.must_reference_option', ['value' => $value, 'type' => $type]));
                    }
                }
            }

            if ($type === 'number' && ! is_numeric($first)) {
                $v->errors()->add('default', (string) __('filaforms::admin.field_form.default_value.validation.number_numeric'));
            }

            if (in_array($type, self::BOOLEAN_TYPES, true) && ! in_array($first, ['0', '1'], true)) {
                $v->errors()->add('default', (string) __('filaforms::admin.field_form.default_value.validation.boolean_zero_one', ['type' => $type]));
            }

            if ($type === 'date' && DateTime::createFromFormat('!Y-m-d', (string) ($first ?? '')) === false) {
                $v->errors()->add('default', (string) __('filaforms::admin.field_form.default_value.validation.date_format'));
            }

            if ($type === 'date-time' && DateTime::createFromFormat('!Y-m-d H:i:s', (string) ($first ?? '')) === false) {
                $v->errors()->add('default', (string) __('filaforms::admin.field_form.default_value.validation.datetime_format'));
            }
        });
    }

    public function hasOptions(): bool
    {
        return app(FieldTypeManager::class)->typeSupports($this->type, 'options');
    }

    public function isRequired(): bool
    {
        return $this->validationRules->toCollection()->contains(fn (ValidationRuleData $rule): bool => $rule->name === 'required');
    }

    public function with(): array
    {
        return [
            'is_required' => $this->isRequired(),
            'has_options' => $this->hasOptions(),
            'options_count' => $this->options->count(),
            'validation_rules_count' => $this->validationRules->count(),
            'has_description' => filled($this->description),
            'has_placeholder' => filled($this->placeholder),
        ];
    }
}
