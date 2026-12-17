<?php

declare(strict_types=1);

namespace FilaForms\Core\Support;

use FilaForms\Core\Models\Form;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class FormTemplates
{
    /** @var array<string, mixed>|null */
    private static ?array $templatesCache = null;

    /**
     * Get all form templates
     */
    public static function getTemplates(): array
    {
        if (self::$templatesCache !== null) {
            return self::$templatesCache;
        }

        $jsonPath = __DIR__.'/../../resources/data/essential-form-templates.json';

        if (! file_exists($jsonPath)) {
            return [];
        }

        $jsonContent = file_get_contents($jsonPath);
        $templates = json_decode($jsonContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [];
        }

        return self::$templatesCache = $templates ?? [];
    }

    /**
     * Get template by key
     */
    public static function getTemplate(string $key): ?array
    {
        $templates = static::getTemplates();

        return $templates[$key] ?? null;
    }

    /**
     * Apply template to a form
     */
    public static function applyTemplate(string $templateKey, string $formId): array
    {
        $template = static::getTemplate($templateKey);

        if ($template === null || $template === []) {
            return [];
        }

        $timestamp = now()->timestamp;
        $sections = [];

        foreach ($template['sections'] as $sectionIndex => $section) {
            $sectionData = [
                'name' => $section['name'],
                'description' => $section['description'] ?? null,
                'code' => 'section_'.$timestamp.'_'.$sectionIndex,
                'active' => true,
            ];

            $fields = [];
            foreach ($section['fields'] as $fieldIndex => $field) {
                $options = [];
                if (isset($field['options'])) {
                    foreach ($field['options'] as $option) {
                        $options[] = [
                            'label' => $option['label'] ?? $option['value'],
                            'value' => $option['value'],
                        ];
                    }
                }

                $fieldData = [
                    'id' => Str::ulid()->toString(),
                    'label' => $field['label'],
                    'type' => $field['type'],
                    'code' => $field['code'].'_'.$timestamp.'_'.$fieldIndex,
                    'description' => $field['description'] ?? null,
                    'placeholder' => $field['placeholder'] ?? null,
                    'width' => (string) ($field['width'] ?? '100'),
                    'active' => true,
                    'settings' => $field['settings'] ?? [],
                    'validationRules' => self::buildValidationRules($field),
                    'options' => $options,
                    'default' => self::buildDefault($field),
                ];

                $fields[] = $fieldData;
            }

            $sectionData['fields'] = $fields;
            $sections[] = $sectionData;
        }

        return $sections;
    }

    /**
     * Build the validation rule list for a template field.
     *
     * Supports the `required` shorthand and a full `validation` list of
     * `{"name": "min", "parameters": ["3"]}` entries.
     *
     * @param  array<string, mixed>  $field
     * @return array<int, array{name: string, parameters: array<int, string>}>
     */
    private static function buildValidationRules(array $field): array
    {
        $rules = [];

        if (($field['required'] ?? false) === true) {
            $rules[] = [
                'name' => 'required',
                'parameters' => [],
            ];
        }

        foreach ($field['validation'] ?? [] as $rule) {
            $name = is_array($rule) ? ($rule['name'] ?? null) : $rule;
            if (! is_string($name)) {
                continue;
            }

            if ($name === '') {
                continue;
            }

            if (Arr::first($rules, fn (array $existing): bool => $existing['name'] === $name) !== null) {
                continue;
            }

            $rules[] = [
                'name' => $name,
                'parameters' => array_map(
                    fn (mixed $parameter): string => (string) $parameter,
                    array_values((array) (is_array($rule) ? ($rule['parameters'] ?? []) : [])),
                ),
            ];
        }

        return $rules;
    }

    /**
     * Normalise a template default value into the list shape fields expect.
     *
     * @param  array<string, mixed>  $field
     * @return array<int, string>|null
     */
    private static function buildDefault(array $field): ?array
    {
        if (! array_key_exists('default', $field) || $field['default'] === null) {
            return null;
        }

        return array_map(
            fn (mixed $value): string => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
            array_values((array) $field['default']),
        );
    }

    /**
     * Convert a template to a FormSchemaData-compatible array for LiveFormPreview.
     *
     * @return array{schema: array{sections: array<int, mixed>}}|array{}
     */
    public static function toFormSchemaArray(string $templateKey): array
    {
        $sections = static::applyTemplate($templateKey, 'preview');

        if ($sections === []) {
            return [];
        }

        return [
            'schema' => [
                'sections' => $sections,
            ],
        ];
    }

    /**
     * Create a Form from a template.
     *
     * @param  array<string, mixed>  $extraFormData
     */
    public static function createFormFromTemplate(string $templateKey, array $extraFormData = []): ?Form
    {
        $templateData = static::getTemplate($templateKey);

        if ($templateData === null) {
            return null;
        }

        $slug = Str::slug($templateData['name']);
        $originalSlug = $slug;
        $counter = 1;

        while (Form::query()->where('slug', $slug)->exists()) {
            $counter++;
            $slug = sprintf('%s-%d', $originalSlug, $counter);
        }

        $notificationConfig = $templateData['notification_config'] ?? [];

        $formData = array_merge([
            'name' => $templateData['name'],
            'slug' => $slug,
            'description' => $templateData['description'] ?? null,
            'active' => true,
        ], self::experienceAttributes($templateData), self::notificationAttributes($notificationConfig), $extraFormData);

        $form = Form::create($formData);

        $sections = static::applyTemplate($templateKey, (string) $form->id);

        if ($sections === []) {
            return $form;
        }

        $form->clearFormSchema();

        foreach ($sections as $sectionData) {
            $fields = $sectionData['fields'];
            unset($sectionData['fields']);

            $form->addSection($sectionData);

            $formSchema = $form->fresh()->getFormSchema();
            $newSection = $formSchema->sections->toCollection()->last();

            foreach ($fields as $fieldData) {
                $form->addField($newSection->id, $fieldData);
            }
        }

        $form = $form->fresh();

        self::linkAutoResponseField($form, $templateData, $notificationConfig, $extraFormData);

        return $form->fresh();
    }

    /**
     * @param  array<string, mixed>  $templateData
     * @return array<string, mixed>
     */
    private static function experienceAttributes(array $templateData): array
    {
        $experience = $templateData['experience'] ?? [];

        if ($experience === []) {
            return [];
        }

        return ['settings' => ['experience' => $experience]];
    }

    /**
     * The auto-response field is a field code, which only exists once the form is saved.
     *
     * @param  array<string, mixed>  $notificationConfig
     * @return array<string, mixed>
     */
    private static function notificationAttributes(array $notificationConfig): array
    {
        if ($notificationConfig === []) {
            return [];
        }

        return ['notification_config' => Arr::except($notificationConfig, ['auto_response_email_field'])];
    }

    /**
     * @param  array<string, mixed>  $templateData
     * @param  array<string, mixed>  $notificationConfig
     * @param  array<string, mixed>  $extraFormData
     */
    private static function linkAutoResponseField(Form $form, array $templateData, array $notificationConfig, array $extraFormData): void
    {
        $templateFieldCode = $notificationConfig['auto_response_email_field'] ?? null;

        if (! is_string($templateFieldCode) || array_key_exists('notification_config', $extraFormData)) {
            return;
        }

        $fieldCode = self::createdFieldCode($form, $templateData, $templateFieldCode);

        if ($fieldCode === null) {
            return;
        }

        $form->update([
            'notification_config' => array_merge($notificationConfig, [
                'auto_response_email_field' => $fieldCode,
            ]),
        ]);
    }

    /**
     * Map a template field code onto the code generated when the form was saved.
     *
     * @param  array<string, mixed>  $templateData
     */
    private static function createdFieldCode(Form $form, array $templateData, string $templateFieldCode): ?string
    {
        $templateCodes = [];

        foreach ($templateData['sections'] as $section) {
            foreach ($section['fields'] as $field) {
                $templateCodes[] = $field['code'];
            }
        }

        $index = array_search($templateFieldCode, $templateCodes, true);

        if ($index === false) {
            return null;
        }

        return $form->getFormSchema()->getAllFields()->toCollection()->get($index)?->code;
    }

    /**
     * Get templates grouped by category
     */
    public static function getTemplatesByCategory(): array
    {
        $templates = static::getTemplates();
        $grouped = [];

        foreach ($templates as $key => $template) {
            $category = $template['category'] ?? 'Other';
            $grouped[$category][$key] = $template;
        }

        return $grouped;
    }

    /**
     * Get template statistics
     */
    public static function getTemplateStats(): array
    {
        $templates = static::getTemplates();

        return [
            'total_templates' => count($templates),
            'categories' => array_keys(static::getTemplatesByCategory()),
            'category_counts' => array_map(
                fn (array $category): int => count($category),
                static::getTemplatesByCategory()
            ),
        ];
    }
}
